# PRODUCT REQUIREMENT DOCUMENT (PRD)
## Sinkronisasi Aman Data Backup Production ke Database Staging (Port 3308)

---

## 1. Ringkasan Eksekutif & Latar Belakang (Executive Summary)

### 1.1 Latar Belakang
Aplikasi SIPADI sedang dalam masa transisi dari sistem lama (arsitektur berbasis `karyawan_id` langsung) menuju arsitektur baru berbasis **Multi-Assignment Jabatan** (tabel `tb_jabatan_assignment`, `document_actors`, `document_recipients`, dan time-aware snapshot). 

Selama server production lama masih beroperasi aktif sebelum *sunset*, operasional kantor terus menghasilkan data transaksi harian (Surat Masuk, Surat Keluar, Memorandum, Disposisi, Tembusan). Secara berkala, data dari file backup/dump production perlu disinkronkan ke server staging (**MySQL Port 3308**) agar lingkungan staging memiliki data termutakhir untuk verifikasi user (UAT) dan persiapan akhir *cut-off*.

### 1.2 Masalah yang Dihadapi (Problem Statement)
1. **Risiko Struktur Tertimpa (*Drop Table*)**: File backup SQL dari production lama memuat perintah `DROP TABLE IF EXISTS` dan `CREATE TABLE` lama. Jika file dump di-import langsung (`mysql < backup.sql`), seluruh tabel baru (seperti `tb_jabatan_assignment`, kolom `*_assignment_id`, dan snapshot historis) akan terhapus seketika.
2. **Ketiadaan Data Assignment di Production**: Data transaksi baru dari production hanya memiliki referensi `id_karyawan`, belum memiliki `assignment_id` maupun payload snapshot.
3. **Integritas Relasi yang Sudah Dibenahi**: Ribuan dokumen lama di staging telah melalui proses rekonsiliasi dan perbaikan relasi. Data yang sudah rapi ini tidak boleh tertimpa atau rusak kembali.

### 1.3 Tujuan Proyek (Goals & Objectives)
- Menyediakan mekanisme sinkronisasi data yang **100% aman (Zero-Risk of Data Corruption)**.
- Menjamin port **3306 (DB Local Utama) tetap terisolasi** tanpa ada operasi baca/tulis sama sekali.
- Mengadopsi prinsip **Insert-Only (Skip Existing Data)**: Hanya mengambil data dengan ID baru yang belum ada di staging.
- Melakukan **Backfill & Rekonsiliasi Otomatis** untuk kolom assignment dan snapshot pada data baru yang masuk.
- Menyediakan pelaporan audit selisih (*diff checking report*) yang transparan sebelum commit data dijalankan.

---

## 2. Prinsip & Batasan Keamanan (Safety Guardrails & Constraints)

| Guardrail | Ketentuan Wajib |
| :--- | :--- |
| **Mandatory Safety Backup** | **WAJIB**: Sebelum proses modifikasi/insert data ke database Staging (3308) dijalankan, **database Staging harus di-backup penuh terlebih dahulu (`mysqldump`)** dengan penamaan timestamp (misal: `backup_staging_before_sync_YYYYMMDD_HHmmss.sql`). Ini menjamin adanya *safety net* / titik pemulihan instan jika terjadi hal-hal di luar dugaan. |
| **Isolasi Database** | Target sinkronisasi **hanya** database staging pada **Port 3308** (`sipadi_staging`). Port 3306 dilarang keras dihubungkan. |
| **No Drop Table** | Dilarang menjalankan query dump mentah yang memuat `DROP TABLE`, `TRUNCATE`, atau `REPLACE INTO`. |
| **Staging Assignment Immutability Lock** | **Kuncian Absolut**: Kolom `*_assignment_id`, relasi kanonikal, dan snapshot historis pada dokumen yang **sudah ada di Staging DILARANG KERAS diubah/direset**. Hasil rekonsiliasi assignment dan PLH di Staging bersifat permanen. |
| **State Advancement Policy (Anti-Duplikasi)** | Jika dokumen sudah ada di Staging dengan status masih aktif (misal `draft` / `menunggu_persetujuan`), tetapi di dump Production sudah `selesai` / `batal`, maka **TIDAK BOLEH di-INSERT baru (mencegah dobel)**. Sistem hanya melakukan **UPDATE SELEKTIF** pada baris ID yang sama untuk kolom status, nomor resmi, dan tanggal resmi. Kolom assignment tetap terlindungi. |
| **Explicit Column Mapping** | Operasi insert tidak boleh menggunakan `INSERT INTO table VALUES (...)` tanpa menyebutkan nama kolom secara eksplisit, karena jumlah kolom di staging lebih banyak dibanding production lama. |
| **Atomisitas Transaksi** | Sinkronisasi per tabel transaksi wajib dibungkus dalam DB Transaction (`begin` - `commit` / `rollback`). |

---

## 3. Cakupan Tabel yang Disinkronkan (Scope of Synchronization)

Tabel transaksi utama yang diproses mencakup:

1. **Modul Surat Masuk**:
   - `tb_surat_masuk` (PK: `id_surat_masuk`)
   - `tb_lampiran_surat_masuk`
   - `tb_tembusan_suratmasuk`
2. **Modul Surat Keluar**:
   - `tb_surat_keluar` (PK: `id_surat_keluar`)
   - `tb_penerima_surat_keluar`
   - `tb_tembusan_surat_keluar`
   - `tb_surat_keluar_pemeriksa`
   - `tb_file_surat`
3. **Modul Memorandum**:
   - `tb_memo` (PK: `id_memo`)
   - `tb_memo_penerima`
   - `tb_tembusan_memo`
   - `tb_memo_approvals`
   - `tb_file_memo`
4. **Modul Disposisi**:
   - `tb_disposisi_suratmasuk` & `tb_disposisi_suratmasuk_detail`
   - `tb_disposisi_memo` & `tb_disposisi_detail`
   - `tb_tembusan_disposisi_surat` & `tb_tembusan_disposisi_memo`

---

## 4. Alur & Arsitektur Solusi (End-to-End Workflow)

```mermaid
flowchart TD
    subgraph Input ["1. Input Source"]
        A["File Backup Production (.sql)"]
    end

    subgraph Inspection ["2. Audit & Diff Checking (Read-Only)"]
        B["SQL Dump Parser Stream"]
        C["Pemeriksaan Struktur Kolom Dump"]
        D["Diff Checker vs DB Staging (Port 3308)"]
        E["Laporan Selisih Data (Diff Report)"]
    end

    subgraph Decision ["3. Review & Approval"]
        F{"Data Sesuai & Disetujui?"}
    end

    subgraph Backup ["4. Mandatory Safety Backup"]
        G["Full Backup Database Staging 3308<br/>(mysqldump safety snapshot)"]
    end

    subgraph Ingestion ["5. Safe Ingestion (Insert-Only)"]
        H["Eksekusi Insert Baris Baru (Explicit Columns)"]
        I["Data Baru Masuk ke DB 3308 (*_assignment_id masih NULL)"]
    end

    subgraph Reconciliation ["6. Automatic Backfill & Reconciliation"]
        J["Time-Aware Assignment Resolver"]
        K["Populasi *_assignment_id aktif"]
        L["Sinkronisasi Canonical Actor & Recipient Snapshot"]
    end

    subgraph Verification ["7. Post-Sync Verification"]
        M["Check Foreign Key & Orphan Records"]
        N["Verifikasi DataTables di Antarmuka Web"]
        O["Selesai (Integritas Terjamin)"]
    end

    A --> B
    B --> C --> D --> E
    E --> F
    F -- Tidak --> X["Investigasi Inkonsistensi / Batal"]
    F -- Ya --> G
    G --> H
    H --> I --> J --> K --> L
    L --> M --> N --> O
```

---

## 5. Rincian Teknis Fase Pelaksanaan

### Fase 1: Pra-Sinkronisasi (Audit & Diff Checking)
- **Tooling**: Skrip PHP CLI mandiri berbasis streaming reader (`fopen` / `fgets`) untuk menghemat konsumsi memori meski file SQL berukuran ratusan Megabyte atau Gigabyte.
- **Deteksi Header Kolom**: Skrip memindai klausa `CREATE TABLE` pada file dump untuk menentukan urutan indeks kolom.
- **Output Audit**:
  - Jumlah total record pada file backup per tabel.
  - Jumlah record yang sudah ada di staging (Skip count).
  - Jumlah record baru yang akan di-insert (New count).
  - Daftar rentang tanggal dokumen baru.

### Fase 2: Mandatory Safety Backup Database Staging
- **Wajib Dijalankan**: Sebelum baris baru di-insert atau diubah, lakukan snapshot penuh (*full dump*) database Staging di Port 3308:
  ```bash
  mysqldump -h 127.0.0.1 -P 3308 -u root -p[password] --databases sipadi_staging > database/backup_staging/backup_staging_before_sync_[TIMESTAMP].sql
  ```
- **Tujuan**: Sebagai *fail-safe* dan jaminan pemulihan 100% instan (*zero-downtime rollback*) jika proses ingesti atau backfill di Fase 3 & 4 mengalami interupsi atau kegagalan tak terduga.

### Fase 3: Eksekusi Ingesti Data (Safe Insert & State Advancement)
Proses ini berjalan dengan dua jalur yang tegas:
1. **Jalur Insert (ID Baru)**:
   - Jika ID dokumen belum ada di Staging, lakukan query:
     `INSERT INTO tabel (kolom_prod_1, kolom_prod_2, ...) VALUES (...)` dengan menyebutkan kolom secara eksplisit.
   - Kolom arsitektur baru di staging (seperti `*_assignment_id`, `assignment_snapshot`) secara aman terisi bawaan `NULL`.
2. **Jalur State Advancement (ID Sudah Ada, Status Berubah)**:
   - Jika ID dokumen sudah ada di Staging dengan status masih aktif (`draft`, `revisi`, `menunggu_persetujuan`, `menunggu_ttd`), namun pada dump statusnya telah `selesai` / `batal`:
   - **DILARANG INSERT BARU (Mencegah Duplikasi)**.
   - Lakukan **UPDATE SELEKTIF** hanya pada kolom: `status_surat` / `status_memo`, `nomor_surat` / `nomor_memo`, `nomor_urut`, `tanggal_surat` / `tanggal_memo`, dan `updated_at`.
   - Kolom `*_assignment_id` dan canonical snapshot yang sudah ada di Staging **100% dipertahankan dan tidak boleh di-reset**.

### Fase 3.5: Standar Sanitasi Data Pra-Insert & Normalisasi String (Wajib Sync)
Berdasarkan evaluasi temuan UAT, file dump dari MySQL production lama membawa karakter literal *escaped* yang merusak tampilan UI jika langsung di-insert mentah. Skrip ingesti **wajib menjalankan sanitasi otomatis**:

1. **Sanitasi String JSON Disposisi (`tb_disposisi_detail` & `tb_disposisi_suratmasuk_detail`)**:
   - Kolom `catatan` yang diawali `{` wajib diproses melalui `stripslashes()` sebelum masuk ke database, sehingga string JSON tersimpan bersih tanpa tanda petik ter-escape (`\"`).
2. **Normalisasi Karakter Newline Enter (`\r\n`)**:
   - Kolom teks multiline pada surat (misalnya `tembusan_eksternal`, `tembusan_internal`, `tujuan_surat`) yang memuat literal string `\r\n` wajib dinormalisasi menjadi pemisah baris enter asli (`\n`), sehingga komponen view tidak memecah baris menjadi karakter mentah `\r\n`.
3. **Pembersihan Whitespace & Format HTML**:
   - Kolom perihal, judul, dan nomor dokumen dibersihkan dari spasi ganda atau trailing newline.

### Fase 4: Tata Kelola Akun Dummy Production & Rekonsiliasi Assignment
Prinsip Utama: **Pondasi Assignment di Database Staging harus tepat, rapi, dan konsisten mengikuti pola standar yang telah sukses kita terapkan pada Bu Fani (ID 854) dan Pak Yuris (ID 853).**

1. **Tata Kelola Akun Dummy Production (.plh)**:
   - Di production lama, admin sering membuat akun karyawan baru dengan NIK dummy (misal `111111.plh`, `22004.2793.Plh`, dll).
   - **Aturan Baku**:
     a. **Dilarang Mengaktifkan Akun Dummy**: Akun dummy di `tb_karyawan` langsung diset `status_id = 2` (nonaktif) agar tidak bisa login dan tidak mengotori master karyawan aktif.
     b. **Auto-Map ke Karyawan Riil**: Seluruh referensi transaksi (`penandatangan_id`, `pembuat_id`, `pemeriksa_id`, atau `dibuat_oleh`) yang merujuk ke ID dummy wajib dialihkan (*remapped*) ke ID karyawan aslinya.
     c. **Pencatatan Hak di `tb_jabatan_assignment`**: Hak wewenang Plh dicatat resmi di tabel `tb_jabatan_assignment` dengan `assignment_type_id = 2` (PLH), status historis (`tidak_aktif`), dan rentang tanggal penugasan yang jelas (`mulai_at` s/d `selesai_at`).

2. **Pola Standar Assignment PLH di Staging (Ref: Kasus Fani & Yuris)**:
   - Pada kasus Bu Fani (`id_karyawan: 61`) dan Pak Yuris (`id_karyawan: 34`):
     - Diberikan baris penugasan resmi dengan `assignment_type_id: 2` (PLH), status historis yang jelas (`tidak_aktif`), dengan rentang tanggal `mulai_at` dan `selesai_at` yang presisi.
     - Akun dummy dari production lama dinonaktifkan (`status_id: 2`), dan seluruh dokumen ditautkan ke karyawan asli dengan assignment ID PLH yang sah tersebut.
   
3. **Penerapan Pola yang Sama untuk Kasus 19–26 Oktober 2026**:
   - **Plh. Direktur Operasi & Komersial**:
     - Aktor: **Pak Adhi Cahyono Nugroho** (`id_karyawan: 2`).
     - Jabatan: **Direktur Operasi & Komersial** (`jabatan_id: 4`).
     - Tipe Assignment: `PLH` (`assignment_type_id: 2`, Assignment ID: 924), status historis (selesai per 26 Oktober 2026).
     - Dokumen memo & surat keluar tanggal 20–26 Oktober yang sebelumnya memakai akun dummy 833 dialihkan ke Pak Adhi dan memegang penugasan sah Plh Dir Ops.
     - Pasca 26 Oktober 2026, dokumen kembali ke penugasan definitif Pak Ferry (`id_karyawan: 4`).
   - **Plh. VP Research**:
     - Aktor: **Pak Ardani. S.P.** (`id_karyawan: 789`).
     - Jabatan: **VP Research** (`jabatan_id: 930`).
     - Tipe Assignment: `PLH` (`assignment_type_id: 2`, Assignment ID: 925), status historis (selesai per 26 Oktober 2026).
     - Dokumen memo & surat keluar tanggal 20–26 Oktober yang ditandatangani Pak Ardani memiliki penugasan sah sebagai Plh VP Research.
     - Pasca 26 Oktober 2026, dokumen kembali ke penugasan definitif Pak Agustinus Budi S (`id_karyawan: 839`).

4. **Ketahanan Lapisan Backend Aplikasi (Defensive Programming)**:
   - **Model Eloquent (`DisposisiDetail`, `DisposisiSuratMasukDetail`, `DisposisiSuratDetail`)**:
     - Dilengkapi *fallback multi-stage unescape* untuk membaca JSON yang ter-escape.
     - Dilengkapi *Anti-Leak Guard*: Dilarang membocorkan string mentah JSON sistem ke UI jika parsing gagal, otomatis digantikan dengan tanda `-`.
   - **Presenter Dokumen (`SuratKeluarDocumentPresenter`)**:
     - Menggunakan `TimeAwareAssignmentResolver` berbasis tanggal referensi dokumen (`referenceDate`), sehingga dokumen masa Plh tetap terkunci menampilkan Plh, sedangkan dokumen baru otomatis definitif.
   - **Modal Riwayat Disposisi**:
     - Menggunakan acuan tanggal transaksi (`$historyRowDate` / `$historyRefDate`) untuk menampilkan label jabatan pemberi/penerima disposisi secara time-aware.

### Fase 5: Validasi Pasca-Sinkronisasi (Quality Assurance)
- **Checklist SQL**:
  - Memastikan tidak ada *orphan row* (misalnya child detail tanpa header parent).
  - Memastikan tidak ada assignment ID bodong/invalid.
  - Memastikan tidak ada akun dummy `.plh` yang berstatus aktif (`status_id = 1`).
  - Memastikan seluruh string JSON disposisi bernilai clean (tidak ada `\"`).
- **Checklist Aplikasi**:
  - Buka antarmuka list DataTables (Surat Masuk, Surat Keluar, Memorandum, Disposisi) di Staging.
  - Buka modal riwayat disposisi: pastikan tidak ada karakter JSON mentah dan label jabatan sesuai tanggal.
  - Buka dokumen Surat Keluar: pastikan daftar tembusan multiline terpecah menjadi daftar bernomor rapi tanpa karakter `\r\n`.
  - Uji preview/cetak PDF dokumen.

---

## 6. Kriteria Keberhasilan (Success Metrics)

1. **Zero Data Loss**: Tidak ada satu pun data transaksi yang hilang atau tertimpa di DB Staging 3308.
2. **Zero Schema Alteration**: Struktur tabel, index, dan kolom baru di staging tidak mengalami perubahan atau *downgrade*.
3. **100% Relasi Terhubung**: Seluruh dokumen baru berhasil terhubung ke assignment jabatan yang valid.
4. **Kecepatan Akses Terjaga**: Performa endpoint DataTables di staging tetap di bawah 1 detik setelah penambahan data baru.

---

## 7. Status Eksekusi & Catatan Keberhasilan (Execution Status)

Seluruh tahapan PRD Sinkronisasi Data Production Dump (`20261027020544.sql`) ke Staging Port 3308 telah selesai dieksekusi dengan hasil:

1. **Fase 1 (Audit & Diff Checking)**: [SELESAI] Terpetakan selisih 12.054 baris transaksi baru.
2. **Fase 2 (Mandatory Safety Backup)**: [SELESAI] Snapshot database Staging aman tersimpan di `database/backup_staging/backup_staging_3308_before_sync_20261027_003632.sql` (293.1 MB).
3. **Fase 3 (Safe Ingestion & State Advancement)**: [SELESAI]
   - Seluruh baris transaksi baru di-insert aman dengan kolom eksplisit.
   - Dokumen draft di Staging yang telah selesai/batal di dump di-update in-place tanpa duplikasi (zero duplicates).
4. **Fase 4 (Pondasi Assignment Standar PLH 19–26 Okt 2026)**: [SELESAI]
   - Meniru pola bersih Bu Fani dan Pak Yuris: dibuatkan penugasan resmi historis untuk Pak Adhi (Plh Dir Ops, ID 924) dan Pak Ardani (Plh VP Research, ID 925).
   - Dokumen memo & surat keluar pada rentang 19–26 Oktober 2026 berhasil ditautkan ke karyawan asli dan penugasan sah tersebut.
   - Akun dummy production (`833`, `907`) dinonaktifkan (`status_id: 2`).
5. **Fase 5 (Validasi QA & Integritas Relasi)**: [SELESAI]
   - Uji relasi *orphan rows*: `0 orphan` (semua child terhubung ke parent yang sah).
   - Database Port 3306 terisolasi 100%.

---

## 8. Eksekusi Sinkronisasi Dump 30 Oktober 2026 (`20261030190348.sql`)

Sinkronisasi data operasional harian 27–30 Oktober 2026 telah selesai dieksekusi pada 30 Oktober 2026 malam dengan rincian:

1. **Fase 1 (Audit & Diff Checking)**: [SELESAI] Terpetakan selisih 16.471 baris transaksi baru (Laporan: `docs/SYNC_AUDIT_20261030_TO_3308.md`).
2. **Fase 2 (Mandatory Safety Backup)**: [SELESAI] Snapshot database Staging aman tersimpan di `database/backup_staging/backup_staging_before_sync_20261030_235100.sql` (335.2 MB).
3. **Fase 3 & 3.5 (Safe Ingestion, State Advancement & Sanitasi)**: [SELESAI]
   - 16.471 baris transaksi baru berhasil di-ingest dengan sanitasi JSON catatan & pembersihan newline enter.
   - State Advancement pada dokumen aktif di Staging berhasil diperbarui in-place tanpa membuat duplikat.
4. **Fase 4 (Pondasi Assignment Standar PLH Pak Carsono - Masa Cuti Pak Isma Rezza 27–28 Okt 2026)**: [SELESAI]
   - Dibuatkan penugasan sah PLH untuk Pak Carsono (`id_karyawan: 35`) pada jabatan aktif Pak Isma Rezza: VP Asset & Information Technology merangkap Ketua Tim Task Force Penertiban Rumah Dinas Sukamandi (`jabatan_id: 1058`), Assignment ID `927`.
   - Memo 6363 dan Memo 6393 terkait pengadaan AI Agent berhasil ditautkan sah ke penugasan PLH ID 927.
   - 5 baris disposisi wewenang dialihkan ke Pak Carsono (`dari_id = 35`, `dari_jabatan_id = 1058`).
   - Akun dummy production (`908` / `1908364.plh`) dipaksa nonaktif (`status_id = 2`).
   - Pasca 28 Oktober 2026, dokumen baru (Memo 6413, 6480, 6557) otomatis kembali definitif ke Pak Isma Rezza (`id_karyawan: 843`, Assignment ID `172`).
5. **Fase 5 (Validasi QA & Integritas Relasi)**: [SELESAI]
   - Uji *orphan rows*: `0 orphan` di seluruh tabel relasi anak.
   - Lembar demo interaktif tersedia di: `public/demo-verifikasi-sync-carsono-ismarezza.html`.
   - Database Port 3306 100% terisolasi.

