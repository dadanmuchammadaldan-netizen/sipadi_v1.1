# Laporan Analisis: Resolusi Storage Lampiran & Alur Broadcast SIPADI

Dokumen ini disusun untuk memberikan penjelasan teknis lengkap, transparan, dan terstruktur mengenai dua hal yang didiskusikan:
1. **Resolusi Folder Lampiran Dokumen Lama vs Baru** dan penyebab munculnya flash alert *"File fisik lampiran (...) belum tersedia di penyimpanan lokal"*.
2. **Arsitektur Alur Surat Broadcast & Logika Status Baca (*Read / Unread*)** pada akun Sekretaris di SIPADI.

> [!IMPORTANT]
> **Catatan Integritas Data:** Sesuai instruksi, investigasi ini dilakukan secara *read-only*. Tidak ada mutasi, manipulasi, penghapusan, atau perubahan apa pun pada database `sipadi`.

---

## BAGIAN 1: Analisis Storage & Path Lampiran Dokumen

### 1.1 Mengapa Muncul Pesan Peringatan Kuning?
Pesan:
```text
Peringatan: File fisik lampiran (Bab I Membangun Tropical Precision Genetics Company.pdf) belum tersedia di penyimpanan lokal.
```
Dan:
```text
Peringatan: File fisik lampiran (memo-10-MM-PDP.20-SHS.01.02-05-X-2026.pdf Permohonan Persetujuan dan Pembayaran Biaya Penulisan Naskah Buku.pdf) belum tersedia di penyimpanan lokal.
```

Pesan ini **bukan error sistem / bug kode**, melainkan fitur keamanan *Graceful Fallback* yang sengaja dibangun di controller (`Kotakproses\MemorandumController::previewLampiran`):
```php
$absolutePath = StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);
$fileExists = $absolutePath !== null && is_file($absolutePath);

if (! $fileExists) {
    return redirect()
        ->back()
        ->with('warning', 'File fisik lampiran (' . $filename . ') belum tersedia di penyimpanan lokal.');
}
```
Jika file fisik tidak ditemukan pada disk lokal, sistem **tidak membuat layar putih / error 500 crash**, melainkan kembali ke halaman detail dengan peringatan informatif.

---

### 1.2 Fakta Hasil Pengecekan Lingkungan Lokal
Dari hasil penelusuran disk lokal pada `E:\Local\SIPADI\storage\app\public`:
1. **Ukuran Penyimpanan Lokal:** Total seluruh folder `storage\app\public` di komputer lokal saat ini hanya **39.1 MB** (174 file), yang didominasi oleh file-file uji coba baru (seperti ID memo `6570`, `6571`, `6572` bulan November 2026).
2. **Kondisi Database:** Database yang digunakan di lokal adalah hasil *import dump SQL* dari server. Di dalam database, tercatat ribuan riwayat dokumen dan lampiran sejak memo ID 1 hingga ribuan (misalnya memo ID `5283` dan `5383`).
3. **Penyebab Utama:** File fisik PDF/DOCX lampiran dokumen lama (yang diupload beberapa bulan lalu di server) **secara fisik memang belum disinkronkan / belum di-copy dari server staging/production ke laptop/komputer lokal ini**. Karena filenya tidak ada di harddisk lokal, maka fungsi `is_file()` menghasilkan `false`.

---

### 1.3 Penyelarasan Path: Lama vs Baru
Kekhawatiran Anda mengenai perbedaan struktur path folder lama dan baru sangat tepat:
* **Format Modern (Standar Baru):**
  - File Final Memo: `storage/app/public/documents/memorandum/{id_memo}/memo-xxx.pdf`
  - File Lampiran Memo: `storage/app/public/documents/memorandum/attachments/{id_memo}/{nama_file}`
* **Format Lama / Legacy (Tahun Lalu / Awal):**
  - File Lampiran tanpa subfolder `attachments`: `storage/app/public/documents/memorandum/{id_memo}/{nama_file}`
  - File Lampiran dengan prefix `dokumen`: `storage/app/public/dokumen/memorandum/{id_memo}/{nama_file}`

#### Solusi Kode yang Telah Diterapkan:
Kami telah memperluas fungsi `StoragePathService::candidateRelativePaths()` di [StoragePathService.php](file:///e:/Local/SIPADI/app/Services/StoragePathService.php). Sekarang sistem secara otomatis mencari file di **ketiga format folder sekaligus**:
1. `documents/memorandum/attachments/{id_memo}/{file}`
2. `documents/memorandum/{id_memo}/{file}` *(sesuai arahan Anda)*
3. `dokumen/memorandum/{id_memo}/{file}`

Dengan penambahan ini, ketika folder `storage` dari server produksi/staging disinkronkan ke lokal, baik file yang diletakkan langsung di dalam `{id_memo}` maupun di dalam `attachments/{id_memo}` akan **langsung otomatis terbaca tanpa perlu mengubah database**.

---

## BAGIAN 2: Alur Surat Masuk Broadcast & Status Baca Sekretaris

### 2.1 Konsep Dasar Broadcast di SIPADI
Surat Broadcast diatur secara khusus melalui `App\Services\Surat\BroadcastInboxService`:
1. **1 Dokumen Sumber:** Hanya ada 1 record Surat Masuk di `tb_surat_masuk` (`is_broadcast = 1`, tujuan: `Seluruh Pegawai PT Sang Hyang Seri`). Dokumen tidak digandakan ribuan kali agar database tetap ringan.
2. **Distribusi Multi-Inbox:** Sistem mendistribusikan salinan penugasan ke tabel `tb_document_inbox` untuk **setiap `tb_jabatan_assignment` yang berstatus AKTIF**.
3. **Independensi Status Baca:** Setiap penerima memiliki 1 baris di `tb_document_inbox` dengan kolom:
   - `status`: `'unread'` atau `'read'`
   - `read_at`: waktu kapan assignment tersebut membaca surat.
4. **Sifat Dokumen:** `can_dispose = false` (karena berupa edaran/informasi umum untuk seluruh pegawai, bukan surat tugas/disposisi berjenjang).

```mermaid
flowchart TD
    SM["Surat Masuk Broadcast (tb_surat_masuk)<br/>is_broadcast = 1<br/>Tujuan: Seluruh Pegawai PT Sang Hyang Seri"] --> BIS["BroadcastInboxService"]
    BIS --> INBOX1["Inbox Assignment Atasan<br/>tb_document_inbox (status: read/unread)"]
    BIS --> INBOX2["Inbox Assignment Sekretaris<br/>tb_document_inbox (status: read/unread)"]
    BIS --> INBOX3["Inbox Assignment Karyawan Lain<br/>tb_document_inbox (status: read/unread)"]
```

---

### 2.2 Mengapa Filter "Belum Dibaca" Kosong pada Akun Sekretaris?
Pertanyaan Anda:
> *"Apakah hanya sesuai hirarki atasan jadi atasan buka otomatis jadi sudah dibaca gitu? Notifnya ada tapi pas difilter tidak ada yang belum dibacanya, harusnya kan saya yang baca jika ke seluruh karyawan?"*

Dari penelusuran kode pada [SuratController.php](file:///e:/Local/SIPADI/app/Http/Controllers/Surat/SuratController.php#L260-L296), inilah penyebab pasti perilakunya:

#### 1. Mekanisme Akses Sekretaris Pendamping (*Secretary Delegation*)
Pada SIPADI, seorang Sekretaris diberikan hak akses untuk mengelola surat dinas atasannya:
```php
$superiorUserIds = $user->isCurrentAssignmentSekretaris()
    ? $user->getAtasanKaryawanIdsForSekretaris()
    : [];
$assignmentAccessIds = $this->allJabatanAssignmentIds($user); 
// -> Berisi: [Assignment_Sekretaris, Assignment_Atasan_1, Assignment_Atasan_2, ...]
```

#### 2. Logika Query Filter "Belum Dibaca" Saat Ini
Saat Anda memilih filter **"Belum Dibaca"** (`action_filter = 'read:unread'`), sistem menjalankan dua kondisi:
```php
$hasReadExists = function ($sub) use ($assignmentAccessIds) {
    $sub->selectRaw('1')
        ->from('tb_document_inbox')
        ->whereColumn('tb_document_inbox.origin_id', 'tb_surat_masuk.id_surat_masuk')
        ->where('tb_document_inbox.status', '!=', 'unread')
        ->whereIn('tb_document_inbox.recipient_assignment_id', $assignmentAccessIds); // <-- KUNCI PERMASALAHAN
};

$filteredQuery->whereNotExists($hasReadExists);
$filteredQuery->whereNull('tb_surat_masuk.dilihat_tujuan_at');
```

#### Rantai Kejadian yang Terjadi:
1. Ketika surat broadcast terbit, **Atasan** dan **Sekretaris** masing-masing menerima entri di `tb_document_inbox`.
2. Jika **Atasan** membuka surat tersebut di akunnya, maka baris inbox milik **Atasan** berubah menjadi `status = 'read'`.
3. Ketika **Sekretaris** login dan memfilter Surat Masuk dengan opsi **"Belum Dibaca"**:
   - Query mengecek apakah ada inbox yang sudah dibaca pada `$assignmentAccessIds` (yang menggabungkan ID Sekretaris **DAN** ID Atasan).
   - Karena record milik Atasan sudah `read`, maka `hasReadExists` bernilai **TRUE**.
   - Perintah `whereNotExists($hasReadExists)` langsung menganggap surat tersebut **SUDAH DIBACA**, sehingga surat broadcast tersebut **hilang dari daftar filter "Belum Dibaca" milik Sekretaris**.
   - Selain itu, kolom `tb_surat_masuk.dilihat_tujuan_at` yang terisi juga otomatis menyingkirkan surat dari filter unread.

---

## BAGIAN 3: Ringkasan & Solusi Terapan

| Aspek | Kondisi Awal | Solusi yang Diimplementasikan |
| :--- | :--- | :--- |
| **Penyimpanan Lampiran** | Hanya memeriksa `attachments/{id}` & `dokumen/{id}`. | **Sudah ditambahkan:** otomatis memeriksa juga folder `documents/memorandum/{id}` langsung. Jika file fisik di-copy dari server, file langsung terbuka. |
| **Surat Masuk Biasa (Kedinasan)** | Sekretaris membaca atas nama atasan / mendampingi atasan. | Tetap dipertahankan (sesuai SOP administrasi kesekretariatan). |
| **Surat Masuk Broadcast (Seluruh Pegawai)** | Filter unread terpengaruh jika atasan sudah membaca karena ID assignment digabung. | **Sudah diimplementasikan:** Khusus surat dengan flag `is_broadcast = 1`, filter `unread` & pelacakan status baca pada akun Sekretaris diisolasi murni ke `recipient_assignment_id` personal sekretaris sendiri, independen dari status baca atasan. |

---

## BAGIAN 4: Detail Implementasi Kode (Selesai Diterapkan)

1. **[SuratController.php](file:///e:/Local/SIPADI/app/Http/Controllers/Surat/SuratController.php#L263-L320) (`masukDataTablesJson`)**:
   - Menambahkan kondisi branching pada `$hasReadExists`: jika `is_broadcast = 1`, status baca di `tb_document_inbox` **hanya diperiksa pada assignment personal user sendiri (`$activeAssignmentIds`)**. Jika bukan broadcast (`is_broadcast = 0` / null), query tetap menggunakan `$assignmentAccessIds` gabungan bersama atasan.
   - Pada filter `read:unread`: kolom global `tb_surat_masuk.dilihat_tujuan_at` dikecualikan untuk surat broadcast (`orWhere('tb_surat_masuk.is_broadcast', 1)`), sehingga surat broadcast tetap muncul di filter Belum Dibaca selama sekretaris belum membacanya sendiri.
   - Pada pemetaan baris DataTables: `$effectiveRecipientAssignmentIds` dan `$tujuanSudahDilihat` diset khusus personal untuk broadcast agar label/status di tabel mencerminkan status personal sekretaris.

2. **[SuratController.php](file:///e:/Local/SIPADI/app/Http/Controllers/Surat/SuratController.php#L1825-L1835) (`isSekretarisPendampingSuratMasuk`)**:
   - Menambahkan pengecekan eksplisit: jika `is_broadcast = 1`, maka fungsi mengembalikan `false` (bukan pendamping), karena setiap pegawai menerima broadcast secara mandiri.

3. **[SuratController.php](file:///e:/Local/SIPADI/app/Http/Controllers/Surat/SuratController.php#L2175-L2200) (`markAsViewedByTujuan`)**:
   - Ketika sekretaris membuka detail surat broadcast, sistem memperbarui entri inbox menggunakan `$personalAssignmentIds` (milik user sekretaris sendiri), sehingga **tidak akan pernah secara tidak sengaja mengubah status baca inbox milik atasan**.

4. **[NotificationService.php](file:///e:/Local/SIPADI/app/Services/NotificationService.php#L705-L745) (`countsFor`)**:
   - Menyelaraskan query hitungan badge unread Surat Masuk di navbar/sidebar: untuk surat broadcast, badge unread dihitung murni berdasarkan assignment personal user sendiri, sehingga angka badge unread **100% konsisten** dengan daftar surat di filter "Belum Dibaca".

---

### Cara Memanggil Dokumen Ini
Kapan pun Anda ingin merujuk laporan ini di masa mendatang, cukup sebutkan nama filenya:
`LAPORAN_ANALISIS_STORAGE_DAN_ALUR_BROADCAST_SIPADI.md`
Dokumen ini tersimpan secara permanen di direktori kerja proyek (`docs/LAPORAN_ANALISIS_STORAGE_DAN_ALUR_BROADCAST_SIPADI.md`).

