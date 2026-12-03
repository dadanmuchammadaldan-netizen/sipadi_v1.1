# PRODUCT REQUIREMENT DOCUMENT (PRD) & PROTOKOL LINGKUNGAN KERJA
## STANDAR LINGKUNGAN PENGEMBANGAN: STAGING FIRST (PORT 3308) MENUJU LOCAL/PRODUKSI (PORT 3306)

| Kontrol Dokumen | Keterangan |
| :--- | :--- |
| **Judul Kebijakan** | Protokol Pengembangan Berbasis Staging (Port 3308) & Alur Migrasi Lokal (Port 3306) |
| **Aplikasi / Modul** | SIPADI (Sistem Informasi Pengelolaan Arsip dan Dokumen Digital) |
| **Status Dokumen** | **RESMI / WAJIB DIPATUHI (MANDATORY)** |
| **Versi Dokumen** | 1.0.0 |
| **Tanggal Efektif** | 29 Oktober 2026 |

---

## 1. LATAR BELAKANG & KETETAPAN PRINSIP (CORE POLICY)

### 1.1 Latar Belakang Masalah
Dalam proses pengembangan dan pengujian User Acceptance Test (UAT) SIPADI:
1. Web server aplikasi yang diakses via peramban web (browser/UAT) berjalan di atas kontainer Docker (`sipadi-php`, `sipadi-nginx`) yang terhubung langsung ke **Database Staging: MySQL Port 3308 (`sipadi-sync-mysql`)**.
2. Database Staging (Port 3308) merupakan database yang telah mengadopsi arsitektur multi-assignment terbaru (`tb_jabatan_assignment`, `current_assignment_id`, relasi aktor dokumen).
3. Jika penyesuaian data/akun hanya dieksekusi ke database lokal default (Port 3306), maka akun baru atau perubahan skema tidak akan terbaca di web browser UAT, menyebabkan user mengalami kegagalan akses (*login failed*).

### 1.2 Ketetapan Prinsip Mutlak (Ironclad Rules)
1. **STAGING SEBAGAI LINGKUNGAN KERJA UTAMA SAAT INI (PORT 3308)**: 
   Seluruh sinkronisasi data dari backup Production, verifikasi UAT multi-fase (dokumen, aktor, snapshot, PLH), serta pembuatan peran & akun UAT (seperti Admin Operasional) **WAJIB diproses dan diselesaikan secara tuntas 100% di DATABASE STAGING (Port 3308 / `sipadi-sync-mysql`)** terlebih dahulu.
2. **ISOLASI MUTLAK DATABASE LOCAL (PORT 3306) SELAMA PROSES SYNC**: 
   Port 3306 (Local DB) diisolasi penuh dan dilarang disentuh selama proses sinkronisasi dan verifikasi di Staging masih berjalan, guna menghindari konflik skema (skema assignment baru vs legacy) atau kerusakan data.
3. **SINKRONISASI KE LOCAL (PORT 3306) HANYA SETELAH SEMUA SYNC SELESAI**: 
   Sesuai PRD yang benar, **sinkronisasi ke Database Local (Port 3306) HANYA dijalankan setelah seluruh tahapan sinkronisasi Production-to-Staging, rekonsiliasi data, dan UAT selesai secara paripurna**. Tidak ada sinkronisasi parsial atau prematur ke local sebelum Staging tuntas.

---

## 2. PEMETAAN LINGKUNGAN KERJA (ENVIRONMENT MAPPING)

| Parameter | Lingkungan UAT & Aktif Saat Ini (Staging) | Lingkungan Sasaran Akhir (Local / Host) |
| :--- | :--- | :--- |
| **Target Engine** | Docker Container `sipadi-sync-mysql` | Host Machine / Local MySQL |
| **Port Akses Luar** | **3308** | **3306** |
| **Host Jaringan Docker** | `sipadi-sync-mysql:3306` | `host.docker.internal` / `127.0.0.1` |
| **Nama Database** | `sipadi` | `sipadi` |
| **User & Password** | `root` / `root` | `sipadi_codex` / `Sipadi71` |
| **Karakteristik Skema** | **Skema Baru (Modern)**:<br>• Ada `tb_jabatan_assignment`<br>• Kolom `current_assignment_id`<br>• Kolom `nama_karyawan` | **Skema Transisi**:<br>• Belum ada `tb_jabatan_assignment`<br>• Kolom `nama` (legacy) |
| **Web Server App** | `http://localhost` (Nginx Docker Port 80) | CLI / PHP Artisan Host |

---

## 3. PROSEDUR OPERASIONAL STANDAR (SOP) EKSEKUSI DATA & SCRIPT

Setiap perintah migrasi, manipulasi akun, atau penambahan data master selama fase pengembangan wajib mengikuti urutan berikut:

### Langkah 1: Eksekusi ke Database Staging (Port 3308)
Untuk mengeksekusi query atau artisan tinker pada database aktif yang dipakai web server:
* **Via Docker CLI**:
  ```bash
  docker exec sipadi-sync-mysql mysql -uroot -proot sipadi -e "QUERY_SQL"
  ```
* **Via PHP Container (Artisan / Seeder)**:
  ```bash
  docker exec sipadi-php php artisan <perintah>
  ```
* **Via Host Script (PDO ke Port 3308)**:
  ```php
  $pdo = new PDO('mysql:host=127.0.0.1;port=3308;dbname=sipadi', 'root', 'root');
  ```

### Langkah 2: Verifikasi Fungsional & UAT di Web Browser
1. Jalankan pengujian langsung di web browser (misal login akun UAT, modul persuratan, dsb).
2. Konfirmasi bahwa data di database 3308 sinkron dengan apa yang ditampilkan oleh antarmuka SIPADI.
3. Catat seluruh perubahan DDL (struktur tabel) dan DML (data record) ke dalam log migrasi.

### Langkah 3: Protokol Migrasi ke Local (Port 3306) Pasca-UAT
Setelah user menyetujui seluruh hasil UAT:
1. Lakukan backup database Port 3306 terlebih dahulu (`mysqldump`).
2. Terapkan migrasi skema tabel terbaru ke Port 3306.
3. Sinkronkan data master/role/kredensial yang telah tervalidasi ke Port 3306.
4. Uji koneksi ganda untuk memastikan kedua database telah berada pada level keseragaman skema yang identik.

---

## 4. STATUS IMPLEMENTASI FITUR ADMIN OPERASIONAL SAAT INI

Berdasarkan aturan di atas, status akun dan hak akses Admin (PIC Operasional) saat ini:

1. **Database Staging (Port 3308 - Aktif untuk Web)**:
   - Akun: `nik = '9900001'`, `nama_karyawan = 'Admin Operasional'`
   - Level: `level_id = 3` (`admin`)
   - Password: `shsoke` (Bcrypt Hash tervalidasi)
   - Assignment: `current_assignment_id = 926`, `tb_jabatan_assignment` aktif
   - Status Akses: **Lolos verifikasi `hasValidLoginAccess()` & siap dipakai UAT**.

2. **Database Local (Port 3306)**:
   - Akun telah disinkronkan secara paralel agar tidak tertinggal saat migrasi nanti.

3. **Logika Kode & Proteksi Hak Akses (Source Code)**:
   - `app/Models/Karyawan.php`: Method `isAdmin()` & `hasAdminPrivileges()`.
   - `app/Http/Middleware/EnsureAdminOrSuperAdmin.php`: Didaftarkan sebagai alias `admin`.
   - `routes/web.php`: Rute master data dibuka untuk `admin`, rute destruktif (`destroy`) dikunci khusus `superadmin`.
   - `app/Services/FinalDocumentCancellationService.php`: Pembatalan dokumen final dikunci (hanya Superadmin & Penandatangan).

---

## 5. LEMBAR PENGESAHAN KESEPAKATAN ALUR

Dokumen PRD Protokol ini menjadi acuan mutlak agar seluruh tahapan kerja berikutnya **selalu berfokus pada Database Staging (Port 3308)** sampai UAT selesai, sebelum melangkah ke proses migrasi Database Local (Port 3306).
