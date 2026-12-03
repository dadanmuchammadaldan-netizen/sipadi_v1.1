# Standar Operasional Prosedur (SOP) & Alur Sinkronisasi Data Production ke Staging

Dokumen ini menjelaskan alur baku sinkronisasi data dari file backup database (Production/Domain) ke database Staging (**Port 3308**) **tanpa melakukan drop tabel** dan **tanpa merusak relasi assignment jabatan baru**.

Prosedur ini digunakan secara berkala sampai database domain lama diistirahatkan (*sunset*).

---

## 1. Prinsip Utama Keamanan Data

1. **Port 3306 (DB Local Utama) Terisolasi**:
   - Port 3306 tidak pernah dihubungkan, dibaca, atau ditulis selama proses sinkronisasi.
2. **Zero Drop Table di Staging (Port 3308)**:
   - File dump production selalu memuat instruksi `DROP TABLE IF EXISTS ...`.
   - File dump **TIDAK BOLEH** di-import langsung (`mysql < dump.sql`) ke staging.
3. **Penyelamatan Relasi Assignment Baru**:
   - Di production lama, kolom `*_assignment_id` dan tabel `tb_jabatan_assignment` belum ada.
   - Di staging 3308, arsitektur assignment sudah berjalan aktif.
   - Proses sync **hanya memasukkan baris baru (*Insert Only*)** untuk kolom bawaan production, dan membiarkan kolom assignment di staging tetap aman (atau di-backfill untuk data baru).
4. **Audit Terlebih Dahulu (*Diff Checking*)**:
   - Selalu periksa selisih data sebelum melakukan commit/insert.

---

## 2. Diagram Alur Sinkronisasi (Sync Workflow)

```mermaid
flowchart TD
    A["File Dump Backup Production (*.sql)"] --> B["1. Parser & Audit Stream (Read-Only)"]
    C["DB Staging Port 3308"] --> B
    
    B --> D["2. Laporan Selisih Data (Diff Report)"]
    D --> E{"Data Valid & Disetujui?"}
    
    E -- Tidak --> F["Investigasi Inkonsistensi Data"]
    E -- Ya --> G["3. Streaming Sync (INSERT Baris Baru Saja)"]
    
    G --> H["Data Baru Masuk ke DB Staging 3308<br/>(*_assignment_id masih NULL)"]
    H --> I["4. Otomatisasi Backfill Assignment"]
    I --> J["Map *_assignment_id via tb_jabatan_assignment aktif"]
    J --> K["5. Verifikasi Integritas & Finalisasi"]
```

---

## 3. Tahapan Pelaksanaan Teknis

### Tahap 1: Ekstraksi Skema Kolom Dump
Karena dump production tidak selalu menyertakan nama kolom di klausa `INSERT INTO table VALUES (...)`, skema kolom dipetakan langsung dari klausa `CREATE TABLE` pada file dump:

```php
// Baca file dump baris per baris hingga menemukan:
// CREATE TABLE `nama_tabel` (
//   `kolom_1` ...
//   `kolom_2` ...
// )
```

### Tahap 2: Audit Selisih Data (Diff Checking)
Bandingkan Primary Key (PK) dari setiap tabel transaksi antara DB Staging (3308) dengan file backup:
- **`tb_memo`** (PK: `id_memo`)
- **`tb_surat_keluar`** (PK: `id_surat_keluar`)
- **`tb_surat_masuk`** (PK: `id_surat_masuk`)
- **`tb_tembusan_memo`** (PK: `id_tembusan_memo`)
- **`tb_disposisi_*`** (PK masing-masing tabel)

Aturan:
- Jika ID sudah ada di staging: **Lewati (Skip)** agar data dan relasi assignment di staging tidak tertimpa.
- Jika ID belum ada di staging: **Tandai sebagai data baru**.

### Tahap 3: Eksekusi Insert Data Baru
Hanya baris dengan ID baru yang di-insert ke tabel staging dengan mendefinisikan kolom secara eksplisit:

```sql
INSERT INTO `tb_memo` (`id_memo`, `nomor_memo`, `tanggal_memo`, ..., `pembuat_id`, `pemeriksa_id`, `penandatangan_id`)
VALUES (5762, '...', '...', ..., 102, 105, 110);
-- Kolom pembuat_assignment_id, pemeriksa_assignment_id, penandatangan_assignment_id otomatis NULL
```

### Tahap 4: Backfill Assignment Otomatis
Setelah data baru masuk ke staging, jalankan query backfill untuk mengisi nilai assignment yang masih `NULL` dengan merujuk ke tabel master `tb_jabatan_assignment` aktif di port 3308:

#### A. Tabel `tb_memo`
```sql
-- 1. Pembuat Memo
UPDATE tb_memo m
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = m.pembuat_id 
 AND a.is_primary = 1 
 AND a.status = 'aktif'
SET m.pembuat_assignment_id = a.id
WHERE m.pembuat_assignment_id IS NULL AND m.pembuat_id IS NOT NULL;

-- 2. Pemeriksa Memo
UPDATE tb_memo m
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = m.pemeriksa_id 
 AND a.is_primary = 1 
 AND a.status = 'aktif'
SET m.pemeriksa_assignment_id = a.id
WHERE m.pemeriksa_assignment_id IS NULL AND m.pemeriksa_id IS NOT NULL;

-- 3. Penandatangan Memo
UPDATE tb_memo m
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = m.penandatangan_id 
 AND a.is_primary = 1 
 AND a.status = 'aktif'
SET m.penandatangan_assignment_id = a.id
WHERE m.penandatangan_assignment_id IS NULL AND m.penandatangan_id IS NOT NULL;
```

#### B. Tabel `tb_tembusan_memo`
```sql
UPDATE tb_tembusan_memo tm
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = tm.id_karyawan 
 AND a.is_primary = 1 
 AND a.status = 'aktif'
SET tm.assignment_id = a.id
WHERE tm.assignment_id IS NULL AND tm.id_karyawan IS NOT NULL;
```

#### C. Tabel `tb_surat_masuk`
```sql
-- Penginput Surat Masuk
UPDATE tb_surat_masuk sm
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = sm.diinput_oleh 
 AND a.is_primary = 1 
 AND a.status = 'aktif'
SET sm.diinput_assignment_id = a.id
WHERE sm.diinput_assignment_id IS NULL AND sm.diinput_oleh IS NOT NULL;

-- Tujuan Surat Masuk (jika tujuan_id berelasi dengan id_karyawan)
UPDATE tb_surat_masuk sm
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = sm.tujuan_id 
 AND a.is_primary = 1 
 AND a.status = 'aktif'
SET sm.tujuan_assignment_id = a.id
WHERE sm.tujuan_assignment_id IS NULL AND sm.tujuan_id IS NOT NULL;
```

---

## 4. Checklist Verifikasi Setelah Sinkronisasi

Jalankan query verifikasi pada MySQL Port 3308 untuk memastikan integritas:

```sql
-- 1. Cek jumlah data transaksi
SELECT 'tb_memo' AS tabel, COUNT(*) AS total, MAX(id_memo) AS max_id FROM sipadi.tb_memo
UNION ALL
SELECT 'tb_surat_keluar', COUNT(*), MAX(id_surat_keluar) FROM sipadi.tb_surat_keluar
UNION ALL
SELECT 'tb_surat_masuk', COUNT(*), MAX(id_surat_masuk) FROM sipadi.tb_surat_masuk
UNION ALL
SELECT 'tb_tembusan_memo', COUNT(*), MAX(id_tembusan_memo) FROM sipadi.tb_tembusan_memo
UNION ALL
SELECT 'tb_jabatan_assignment', COUNT(*), MAX(id) FROM sipadi.tb_jabatan_assignment;

-- 3. Cek catatan disposisi JSON (harus clean tanpa karakter backslash escape mentah)
SELECT COUNT(*) AS total_disposisi_memo_escaped 
FROM sipadi.tb_disposisi_detail 
WHERE catatan LIKE '%{\\\"%';

SELECT COUNT(*) AS total_disposisi_surat_escaped 
FROM sipadi.tb_disposisi_suratmasuk_detail 
WHERE catatan LIKE '%{\\\"%';
-- (Keduanya harus bernilai 0 / sudah dinormalisasi)
```

---

### Sanitasi Otomatis String JSON Disposisi (Aturan Wajib Sync)
Pada file dump production lama, nilai string JSON pada tabel `tb_disposisi_detail` dan `tb_disposisi_suratmasuk_detail` kerap diekspor dengan tanda petik/garis miring ganda (`\"` atau `\/`). 
Setiap kali melakukan *Insert/Sync*, script sync wajib:
1. Menjalankan fungsi `stripslashes()` pada kolom `catatan` yang diawali `{` sebelum di-insert ke Staging 3308.
2. Memastikan tidak ada backslash ganda yang tersimpan di database.
3. Model Eloquent ([`DisposisiDetail`](file:///e:/Local/SIPADI/app/Models/DisposisiDetail.php) & [`DisposisiSuratMasukDetail`](file:///e:/Local/SIPADI/app/Models/DisposisiSuratMasukDetail.php)) telah dilengkapi *fail-safe unescaping* dan pelindung kebocoran string JSON mentah.

---

## 5. Ringkasan Eksekusi Terakhir (Baseline 13 Oktober 2026)

- **Tanggal Eksekusi**: 14 Oktober 2026
- **Sumber Backup**: `E:\Local\SIPADI\database\bakcup full\20261013193638.sql`
- **Hasil**:
  - `tb_memo`: 5.757 baris (100% assignment terisi)
  - `tb_surat_keluar`: 2.607 baris
  - `tb_surat_masuk`: 3.055 baris (3.054 terisi assignment penginput)
  - `tb_tembusan_memo`: 10.498 baris (100% assignment terisi)
  - `tb_jabatan_assignment`: 870 baris tetap utuh dan aktif.
- **Status Port 3306**: Tidak tersentuh / aman.
