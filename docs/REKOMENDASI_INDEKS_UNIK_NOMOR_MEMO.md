# Rekomendasi & Persiapan Indeks Unik Nomor Memorandum (`tb_memo.nomor_memo`)

Dokumen ini disusun untuk Database Administrator (DBA) dan Tim Teknis SIPADI sebagai panduan mitigasi risiko nomor ganda (*concurrency race condition*) pada penerbitan nomor Memorandum.

---

## 1. Analisis Teknis Aplikasi

Pada [MemoApprovalController.php](file:///e:/Local/SIPADI/app/Http/Controllers/Kotakproses/Memorandum/MemoApprovalController.php):
- Penomoran memorandum di-generate saat persetujuan penandatangan final.
- Aplikasi menggunakan mekanisme loop retry ($5\times$ percobaan) dengan pengecekan `GenerateNomorMemo::nomorExists($candidateNomor)`.
- **Penguatan Concurrency Telah Diterapkan**:
  `MemoApprovalController::approveTtd()` kini telah dilengkapi dengan penanganan `QueryException` (MySQL driver error code 1062 / SQLSTATE 23000). Jika terjadi *race condition* di mana dua penandatangan mendapatkan nomor urut yang sama di milidetik yang identik, sistem menangkap exception duplikasi kunci unik, mencatat log audit peringatan (`AUDIT_NOMOR_MEMO_DUPLICATE_RETRY`), dan otomatis mencoba nomor urut berikutnya ($candidateUrut = baseUrut + attempt$) hingga $5\times$ percobaan.

---

## 2. Langkah DBA di Server Database (Manual & Terjadwal)

> [!WARNING]
> **Dilarang menjalankan perintah DDL / `ALTER TABLE` sebelum menjalankan query pengecekan dan pembersihan prasyarat di bawah ini.**

### Langkah A: Pengecekan Data Duplikat Eksisting (READ-ONLY)
Jalankan query berikut di konsol MySQL produksi:

```sql
SELECT nomor_memo, COUNT(*) AS count
FROM tb_memo
WHERE nomor_memo IS NOT NULL 
  AND nomor_memo <> '' 
  AND nomor_memo <> 'DRAFT'
GROUP BY nomor_memo
HAVING COUNT(*) > 1;
```

- Jika hasil query adalah **Empty set (0 rows)**: data historis aman, tidak ada nomor memorandum yang bertabrakan.
- Jika ditemukan duplikat: lakukan resolusi data historis (misal koreksi nomor salah satu dokumen) sebelum menambahkan constraint unik.

### Langkah B: Prasyarat Pembersihan Nilai Kosong & 'DRAFT'
Di MySQL/MariaDB, indeks `UNIQUE` mengizinkan banyak baris bernilai `NULL`. Namun nilai string kosong (`''`) atau string literal `'DRAFT'` yang berulang akan memicu error `1062: Duplicate entry for key 'tb_memo_nomor_memo_unique'`.

Oleh karena itu, sebelum membuat indeks unik, jalankan query normalisasi berikut:

```sql
UPDATE tb_memo SET nomor_memo = NULL WHERE nomor_memo = '' OR nomor_memo = 'DRAFT';
```

#### Verifikasi Kode Terhadap Nilai `'DRAFT'`
Pemeriksaan menyeluruh pada seluruh codebase menemukan hanya 2 lokasi yang membaca string `'DRAFT'`:
1. `app/Http/Controllers/Kotakproses/Memorandum/MemoApprovalController.php`:
   `if (empty($memo->nomor_memo) || $memo->nomor_memo === 'DRAFT')`
   $\rightarrow$ Menggunakan `empty()`, sehingga nilai `NULL` dievaluasi sebagai `true` secara identik.
2. `app/Services/GenerateNomorMemo.php`:
   `->whereNotNull('nomor_memo')->where('nomor_memo', '!=', 'DRAFT')`
   $\rightarrow$ Klausa `whereNotNull('nomor_memo')` langsung mengecualikan `NULL`.

Blade views dan helper preview menggunakan `PreviewNomorMemo::makeForMemo($memo)` yang menghitung nomor preview dinamis saat `nomor_memo` bernilai `NULL`. Dengan demikian, mengubah nilai `''` dan `'DRAFT'` menjadi `NULL` 100% aman dan tidak menimbulkan efek samping atau regresi.

### Langkah C: Penambahan Indeks Unik (DDL)
Setelah Langkah A dan B selesai, DBA dapat menjalankan DDL secara langsung atau melalui migrasi:

```sql
ALTER TABLE `tb_memo` 
ADD UNIQUE KEY `tb_memo_nomor_memo_unique` (`nomor_memo`);
```

Atau menggunakan file draf migrasi Laravel yang telah disiapkan (namun **JANGAN** dijalankan otomatis sebelum DBA mengeksekusi Langkah A dan B):
- File: [2026_11_17_000001_add_unique_index_to_tb_memo_nomor_memo.php](file:///e:/Local/SIPADI/database/migrations/2026_11_17_000001_add_unique_index_to_tb_memo_nomor_memo.php)

---

## 3. Ringkasan Status

| Komponen | Status | Keterangan |
| :--- | :--- | :--- |
| **Pengecekan Duplikat SQL** | Siap | Siap dijalankan oleh User/DBA |
| **Prasyarat Cleanup SQL** | Siap | `UPDATE tb_memo SET nomor_memo = NULL...` |
| **Draf Migrasi Laravel** | Siap | Tersedia di `database/migrations/` (Status: Draft, belum dijalankan) |
| **Retry Concurrency Controller** | Aktif | Menangani error 1062 / 23000 pada `approveTtd` dengan retry nomor urut berikutnya |
