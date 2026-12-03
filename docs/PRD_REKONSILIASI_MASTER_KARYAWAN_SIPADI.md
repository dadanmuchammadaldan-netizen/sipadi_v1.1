# PRD & Panduan Rekonsiliasi: Master Data Karyawan & Kontak SIPADI

---

## 1. Latar Belakang & Identifikasi Masalah

Berdasarkan audit forensik pada tabel `tb_karyawan` (total 856 akun karyawan) dan penelusuran file dump database historis dari tanggal 17 Juni 2026 (`20260617185141.sql`) hingga backup staging 31 Oktober 2026 (`staging_backup_3308_20261031_golden.sql`), ditemukan anomali data kontak pada modul **Superadmin ➔ Master Karyawan**:

1. **Silang Data Kontak (Nama vs Email vs No HP)**:
   * Terdapat sekitar **201 akun karyawan** di mana alamat email dan nomor HP yang tercantum di profil tidak sesuai dengan nama pejabat/staf pemegang akun tersebut.
   * Contoh Kasus Nyata di Database:
     * **ID 28 (Fitri Yunita Lestiowati, A.Md - NIK: 0712060)**: Memiliki email `risdamayanti88@gmail.com` dan No HP `6287877557343` (milik Risda Damayanti).
     * **ID 22 (Risda Damayanti, S.E - NIK: 141908)**: Memiliki email kantor `fitri.yunita@ptsanghyangseri.co.id`.
     * **ID 5 (Isma Rezza Indrata, S.E. - NIK: 091632)**: Memiliki email kantor `Muslih@ptsanghyangseri.co.id` (milik Ir. Muslih, MM di ID 824).
     * **ID 8 (Taris Sugiarto, S.P. - NIK: 9903023)**: Memiliki email kantor `Liwan.Panjaitan@ptsanghyangseri.co.id` (milik Liwan Panjaitan di ID 838).
     * **ID 20 (Linda Yostiana, A.Md - NIK: 1012126)**: Memiliki email kantor `Aditya.Bima@ptsanghyangseri.co.id`.
     * **ID 97 (Aditya Bima Shakti, S.E - NIK: 1804336)**: Memiliki email kantor `Aji.Kusumawardana@ptsanghyangseri.co.id`.
2. **Nomor HP Dummy Masif**:
   * Lebih dari **640 akun karyawan** memiliki nomor HP bernilai dummy `'0'`.
   * Terdapat artefak karakter baris baru Windows (`\r`) di belakang nomor HP (misal: `'0812... \r'`).
3. **Penyebab Utama (Akar Masalah)**:
   * **Account Recycling (Daur Ulang Akun) oleh Admin Lama**: Ketika seorang pejabat/staf berganti, admin lama sering kali mengedit akun yang sudah ada (mengubah Nama dan NIK), tetapi mengabaikan nomor HP dan email orang lama.
   * **Sortir Kolom Excel Parsial di Masa Lalu**: Saat data awal diimpor dari spreadsheet, kolom Nama disortir tanpa menyeleksi kolom Email/No HP, mengakibatkan data kontak bergeser beberapa baris dari nama aslinya.

---

## 2. Analisis Dampak & Keamanan Sistem

### Mengapa Alur Persuratan SIPADI Tetap Berjalan Normal?
* **Fondasi Dokumen Modern**: Alur Surat Masuk, Surat Keluar, Persetujuan Kotak Proses, dan Disposisi di SIPADI berpatokan pada **`assignment_id` (Penugasan Jabatan Aktif)** dan relasi pohon jabatan, dengan fallback ke `id_karyawan`.
* **Kolom `no_hp` dan `email` tidak digunakan dalam query otorisasi dokumen**: Tidak ada filter surat atau permission yang mengecek kolom email/HP.
* **Autentikasi Login Berbasis NIK**: Seluruh karyawan (termasuk Ibu Fitri Yunita yang aktif bekerja) login menggunakan **NIK dan Password**, bukan email. Oleh karena itu, operasional sehari-hari tidak terganggu.

### Risiko yang Perlu Diantisipasi Jika Data Tidak Dirapikan:
1. **Fitur Notifikasi WhatsApp / SMS Gateway**: Jika modul notifikasi otomatis diaktifkan, pesan notifikasi dinas bisa terkirim ke nomor orang lain.
2. **Fitur Reset Password via Email**: Jika ada karyawan mereset password via email, link verifikasi bisa terkirim ke alamat email pemilik lama.

---

## 3. Prinsip Mutlak Rekonsiliasi (Non-Negotiable Constraints)

> 1. **ZERO IMPACT TO DOCUMENT WORKFLOW**: Kolom `id_karyawan`, `nik`, `password`, dan `current_assignment_id` **DILARANG DIUBAH**. Seluruh relasi dokumen persuratan harus tetap utuh 100%.
> 2. **SURGICAL & TARGETED UPDATES**: Penataan kontak hanya menyentuh kolom `email` dan `no_hp` secara eksplisit (`WHERE id_karyawan = X AND nik = 'Y'`).
> 3. **MANDATORY BACKUP & ROLLBACK**: Setiap eksekusi SQL wajib diawali dengan pencadangan dump tabel dan penyediaan skrip pembatalan (*rollback*) darurat.
> 4. **TEST ON LOCAL FIRST**: Dilarang mengeksekusi di server produksi sebelum diverifikasi secara visual dan fungsional di lingkungan lokal.

---

## 4. Alur Standar Operasional Prosedur (SOP) Rekonsiliasi

```mermaid
flowchart TD
    subgraph S1 ["Tahap 1: Safety Net (Backup Penuh)"]
        B1["Export Dump tb_karyawan (.sql)"]
        B2["Verifikasi Integritas File Backup (856 Record Utuh)"]
    end

    subgraph S2 ["Tahap 2: Penyusunan Query Terarah & Rollback"]
        Q1["Susun Query Surgical UPDATE"]
        Q2["Susun Query Rollback SQL"]
        Q3["Review Bersama Tim / Pengguna"]
    end

    subgraph S3 ["Tahap 3: Uji Coba di Database Lokal"]
        E1["Jalankan di MySQL Lokal"]
        E2["Validasi Affected Rows"]
    end

    subgraph S4 ["Tahap 4: Verifikasi Visual & Fungsional"]
        V1["Buka Menu Master Karyawan Superadmin di Browser"]
        V2["Cek Akun Target (Fitri, Risda, Muslih, Liwan, Aditya)"]
        V3["Uji Login & Alur Surat Masuk/Keluar"]
    end

    subgraph S5 ["Tahap 5: Deployment Server (Jika Sudah Ditetapkan)"]
        D1["Serahkan Script Teruji ke Tim Server"]
        D2["Eksekusi & Verifikasi Akhir di Server"]
    end

    S1 --> S2 --> S3 --> S4 --> S5
```

---

## 5. Rencana Query SQL Terarah (Surgical SQL)

File skrip yang disiapkan untuk dieksekusi saat tahapan ini dikerjakan:

### A. File Eksekusi: `perapihan_kontak_karyawan_manual.sql`
```sql
-- ========================================================
-- 1. PEMBERSIHAN NOMOR HP DUMMY '0' & ARTEFAK WHITESPACE
-- ========================================================
UPDATE tb_karyawan 
SET no_hp = NULL 
WHERE no_hp = '0' OR no_hp = '0\r' OR no_hp = '' OR no_hp = '\r';

-- Bersihkan karakter \r pada nomor HP yang valid
UPDATE tb_karyawan 
SET no_hp = TRIM(REPLACE(REPLACE(no_hp, '\r', ''), '\n', ''))
WHERE no_hp IS NOT NULL AND no_hp != '';

-- ========================================================
-- 2. PENATAAN EMAIL & NO HP TERTUKAR (CROSS-MATCH RECOVERY)
-- ========================================================

-- Kasus 1: Bu Fitri Yunita Lestiowati & Bu Risda Damayanti
UPDATE tb_karyawan 
SET email = 'fitri.yunita@ptsanghyangseri.co.id', no_hp = NULL 
WHERE id_karyawan = 28 AND nik = '0712060';

UPDATE tb_karyawan 
SET email = 'risdamayanti88@gmail.com', no_hp = '6287877557343' 
WHERE id_karyawan = 22 AND nik = '141908';

-- Kasus 2: Pak Isma Rezza Indrata & Ir. Muslih, MM
UPDATE tb_karyawan 
SET email = 'Muslih@ptsanghyangseri.co.id' 
WHERE id_karyawan = 824 AND nik = '9710.2168';

UPDATE tb_karyawan 
SET email = NULL 
WHERE id_karyawan = 5 AND nik = '091632';

-- Kasus 3: Pak Taris Sugiarto & Pak Liwan Panjaitan
UPDATE tb_karyawan 
SET email = 'Liwan.Panjaitan@ptsanghyangseri.co.id' 
WHERE id_karyawan = 838 AND nik = '0608048';

UPDATE tb_karyawan 
SET email = NULL 
WHERE id_karyawan = 8 AND nik = '9903023';

-- Kasus 4: Ibu Linda Yostiana & Pak Aditya Bima Shakti
UPDATE tb_karyawan 
SET email = 'Aditya.Bima@ptsanghyangseri.co.id', no_hp = '08977607795' 
WHERE id_karyawan = 97 AND nik = '1804336';

UPDATE tb_karyawan 
SET email = NULL, no_hp = '628997607795' 
WHERE id_karyawan = 20 AND nik = '1012126';

-- Kasus 5: Pak Rangga Granadia & Pak Adhitya Pria Pratama
UPDATE tb_karyawan 
SET email = 'Adhitya.Pria@ptsanghyangseri.co.id', no_hp = '628112112924' 
WHERE id_karyawan = 358 AND nik = '1103150';

UPDATE tb_karyawan 
SET email = NULL, no_hp = NULL 
WHERE id_karyawan = 47 AND nik = '0809062';
```

### B. File Pembatalan Darurat: `rollback_kontak_karyawan.sql`
Menyiapkan perintah balikan instan jika kondisi data perlu dikembalikan ke bentuk awal sebelum penataan.

---

## 6. Status Dokumen Saat Ini

* **Status Dokumen**: **DRAFT / ARCHIVED FOR FUTURE ROADMAP**
* **Status Eksekusi**: **DITUNDA / BELUM DIKERJAKAN** (Sesuai instruksi pengguna tanggal 2026-11-04, belum ada eksekusi database maupun backup yang dijalankan).
* Dokumen ini berfungsi sebagai panduan resmi yang siap digunakan kapan pun manajemen atau tim pengembang siap melakukan pemutakhiran master data karyawan.
