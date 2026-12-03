# PRODUCT REQUIREMENT DOCUMENT (PRD)
## PERAN & HAK AKSES OPERASIONAL ADMIN (PIC OPERASIONAL)

| Dokumen Kontrol | Keterangan |
| :--- | :--- |
| **Judul Fitur** | Role & Privilege Separation: Operational Admin (PIC) vs Superadmin |
| **Aplikasi / Modul** | SIPADI - Sistem Informasi Pengelolaan Arsip dan Dokumen Digital / Manajemen Master & Penugasan |
| **Versi Dokumen** | 1.0.0 (Resmi Disepakati) |
| **Status Dokumen** | **FINAL / DISETUJUI** |
| **Tanggal Efektif** | 29 Oktober 2026 |

---

## 1. LATAR BELAKANG & TUJUAN BISNIS

### 1.1 Latar Belakang
Operasional administrasi persuratan dan kepegawaian di SIPADI membutuhkan peran pengelola harian (PIC Admin) untuk menangani pembaruan data master, penambahan karyawan, penunjukan masa berlaku Pelaksana Harian (PLH), serta pemeliharaan jabatan tanpa harus selalu menggunakan akun Superadmin. 

Di sisi lain, akun Superadmin memiliki wewenang absolut termasuk tindakan destruktif tingkat tinggi seperti pembatalan sepihak (*document cancellation*) dan penghapusan data master (*hard delete / destroy*). Untuk menjaga integritas data dan memitigasi risiko *human error*, perlu diaktifkan peran **Admin (Level 3)** dengan prinsip:
* Memiliki kemampuan operasional mirip Superadmin (Read, Create, Edit pada seluruh master data & penugasan PLH).
* **Dilarang keras melakukan aksi destruktif (Tanpa Hak Hapus / No Delete, dan Tanpa Hak Pembatalan Dokumen / No Cancel)**.

### 1.2 Tujuan
1. Membagi wewenang operasional antara Superadmin (penuh/destruktif) dan Admin (operasional aman).
2. Memfasilitasi PIC Admin untuk mengelola data master, menambah/mengubah karyawan, dan menginput penugasan PLH/definitif.
3. Melindungi dokumen persuratan yang sudah selesai agar tidak dapat dibatalkan oleh Admin.
4. Mencegah kehilangan data historis dengan menonaktifkan seluruh tombol dan rute penghapusan bagi Admin.
5. Menyediakan akun demo/operasional Admin dengan standar password default instansi (`shsoke`).

---

## 2. RUANG LINGKUP (SCOPE & PRIVILEGE MATRIX)

### 2.1 Matriks Perbandingan Hak Akses

| Area / Modul | Fitur / Aksi | Superadmin | Admin (PIC) | Catatan Keamanan |
| :--- | :--- | :---: | :---: | :--- |
| **Dashboard & Monitoring** | Lihat Statistik & Menu | Ya | Ya | Sama dengan superadmin |
| **Kelola Karyawan** | Lihat & Cari Karyawan | Ya | Ya | - |
| | Tambah Karyawan Baru | Ya | Ya | Untuk operasional kepegawaian |
| | Edit Data Karyawan | Ya | Ya | Ubah nama, jabatan, NIK, status |
| | Hapus Karyawan | Ya | **DILARANG** | Rute & tombol delete disembunyikan |
| **Penugasan Jabatan (PLH/Definitif)** | Lihat Penugasan Aktif & Riwayat | Ya | Ya | - |
| | Tambah Penugasan PLH/Definitif | Ya | Ya | Termasuk upload SK penugasan |
| | Edit Masa Berlaku / Data SK | Ya | Ya | Untuk koreksi tanggal PLH |
| | Hapus Data Penugasan | Ya | **DILARANG** | Riwayat penugasan tidak boleh dihapus |
| **Master Data (Jabatan, Naskah, Arsip, dll)** | Lihat Data Master | Ya | Ya | - |
| | Tambah & Edit Data Master | Ya | Ya | Lengkapi referensi kode instansi |
| | Hapus Data Master | Ya | **DILARANG** | Mencegah referensi broken constraint |
| **Dokumen Persuratan (Memo/Surat)** | Lihat / Pantau (Read-Only) | Ya | Ya | Akses monitoring seluruh berkas |
| | Pembatalan Dokumen Final | Ya | **DILARANG** | Fitur batal hanya Superadmin & TTD |

---

## 3. SPESIFIKASI TEKNIS & ARSITEKTUR

### 3.1 Identifikasi Role di Model Karyawan
Pada file model [`app/Models/Karyawan.php`](file:///e:/Local/SIPADI/app/Models/Karyawan.php):
* `isSuperAdmin()`: Tetap mengecek `id_level == 1` atau nama level `superadmin`.
* `isAdmin()`: Mengecek `id_level == 3` atau nama level `admin`.
* `hasAdminPrivileges()`: Mengecek `$this->isSuperAdmin() || $this->isAdmin()`.

### 3.2 Pemisahan Rute (Route Middleware Isolation)
Pada file rute [`routes/web.php`](file:///e:/Local/SIPADI/routes/web.php):
1. **Grup Menu Operasional Master (Read, Create, Edit):**
   * Dapat diakses oleh `superadmin` dan `admin` (menggunakan middleware `EnsureAdminOrSuperAdmin` atau pengecekan ganda).
   * Meliputi: Dashboard Superadmin, Karyawan (index, create, store, edit, update), Jabatan Assignment (index, create, store, edit, update, preview/download SK), Kode Jabatan, Kode Naskah, Kode Arsip.
2. **Grup Aksi Destruktif (Delete / Destroy):**
   * **Wajib tetap dikunci khusus `superadmin`**.
   * Jika Admin mencoba mengakses URL delete secara langsung, sistem wajib merespons `403 Forbidden`.

### 3.3 Penyesuaian Antarmuka (Blade Views)
* Seluruh tombol `Hapus` / `Delete` pada tabel master data dibungkus pengecekan:
  ```blade
  @if(auth()->user()->isSuperAdmin())
      <button class="btn btn-danger btn-sm ...">Hapus</button>
  @endif
  ```
* Modal dan tombol **Batalkan Dokumen Final** pada dokumen surat keluar/memo:
  ```blade
  @if($canCancelFinalSurat && auth()->user()->isSuperAdmin())
  ```
  Admin tidak akan melihat opsi pembatalan ini.

---

## 4. SPESIFIKASI AKUN ADMIN OPERASIONAL

| Parameter | Konfigurasi Akun |
| :--- | :--- |
| **Level Role** | `id_level = 3` (`admin`) |
| **Nama Pegawai** | PIC Admin SIPADI |
| **Username / NIK** | `admin.sipadi` / `9900001` |
| **Password Default** | `shsoke` (Bcrypt Hash terenkripsi) |
| **Status Akun** | Aktif |
| **Unit Kerja / Jabatan** | Sekretariat Perusahaan / Staf Tata Usaha & Arsip |

---

## 5. TAHAPAN RENCANA IMPLEMENTASI & PROTOKOL LINGKUNGAN (STAGING-FIRST)

> [!IMPORTANT]
> **Ketetapan Lingkungan UAT (Database Staging Port 3308)**:
> Seluruh pembuatan akun, seeding, dan pengujian UAT fitur Admin Operasional **wajib berdiri dan tereksekusi pada Database Staging (Port 3308 / `sipadi-sync-mysql`)** terlebih dahulu karena server web UAT Docker membaca database staging tersebut. Migrasi ke database local (Port 3306) baru dijalankan setelah seluruh skenario UAT selesai dan ditandatangani.

1. **Tahap 1: Penyusunan Helper & Middleware**
   * Tambahkan method `isAdmin()` dan `hasAdminPrivileges()` pada model `Karyawan`.
   * Perbarui middleware `EnsureSuperAdmin` atau buat middleware `EnsureAdminOrSuperAdmin` untuk rute baca, tambah, dan edit.
2. **Tahap 2: Proteksi Rute Destruktif & View**
   * Kunci rute `destroy` agar hanya bisa dieksekusi oleh `superadmin`.
   * Bungkus tombol Hapus dan tombol Batalkan Dokumen pada view blade dengan pengecekan `auth()->user()->isSuperAdmin()`.
3. **Tahap 3: Pembuatan Akun di Database Staging (Port 3308)**
   * Eksekusi insert akun Admin (`nik = 9900001`, `level_id = 3`, password `shsoke`) dan `tb_jabatan_assignment` aktif langsung ke database Staging Docker (`sipadi-sync-mysql`).
4. **Tahap 4: UAT & Verifikasi di Web Browser Staging**
   * Login sebagai Admin di web browser UAT: Pastikan bisa tambah/edit Karyawan & Penugasan PLH.
   * Pastikan tidak ada tombol Hapus dan tidak bisa batalkan dokumen.
   * Login sebagai Superadmin: Pastikan fungsi Superadmin tetap utuh tanpa perubahan.
5. **Tahap 5: Migrasi ke Database Local (Port 3306)**
   * Setelah UAT disetujui penuh (*sign-off*), migrasikan data akun dan skema ke database local 3306.

---

## 6. PENGESAHAN

Dokumen PRD ini telah disepakati bersama pada **29 Oktober 2026** sebagai panduan resmi pengembangan hak akses Admin (PIC Operasional) di SIPADI dengan prinsip **Staging First (Port 3308)**.

