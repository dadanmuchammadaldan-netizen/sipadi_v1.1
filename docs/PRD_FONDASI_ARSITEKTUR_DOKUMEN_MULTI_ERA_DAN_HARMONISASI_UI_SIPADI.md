# PRD: Fondasi Arsitektur Dokumen Multi-Era, Riwayat Assignment Jabatan (Definitif, PLH, PLT), dan Harmonisasi UI SIPADI

| Metadata Dokumen | Keterangan |
| :--- | :--- |
| **Nomor Dokumen** | PRD-SIPADI-2026-008 |
| **Judul** | Arsitektur Dokumen Multi-Era, Riwayat Penugasan Jabatan, & Harmonisasi Antarmuka Pengguna |
| **Status** | **APPROVED & MATANG (Baseline Final)** |
| **Target Lingkungan** | Local, Staging (Port 3308), Production |
| **Batasan Mutlak** | **ZERO DATABASE MUTATION** (Dilarang menjalankan query `UPDATE`, `INSERT`, `DELETE`, atau `ALTER` struktur/data) |

---

## 1. Latar Belakang & Pernyataan Masalah

SIPADI merupakan sistem tata kelola persuratan dinas dan memorandum elektronik perusahaan yang telah beroperasi melintasi beberapa fase evolusi sistem. Seiring berjalannya organisasi, terjadi mutasi berkala, rotasi jabatan, dan penugasan sementara pejabat pelaksana harian/pelaksana tugas (**PLH / PLT**).

Dalam implementasi sebelumnya, muncul sejumlah kendala kritis yang dirasakan pengguna:
1. **Dokumen Historis Hilang Pasca Mutasi / Pergantian Role:** Pegawai yang dimutasi kehilangan akses ke dokumen-dokumen yang dulu pernah mereka proses di jabatan lama karena query controller secara kaku hanya membaca `status = 'aktif'`.
2. **Dokumen Berjalan Terkunci pada Pejabat PLH Non-Aktif:** Dokumen yang sedang menunggu persetujuan/paraf dari seorang pejabat yang saat itu bertindak sebagai PLH (misalnya Memo ID 1364) hilang dari menu persetujuan saat masa tugas PLH tersebut selesai (`status = 'tidak_aktif'`).
3. **Ketidaksesuaian Struktur Path File Fisik Dokumen Lama vs Baru:** Format direktori lampiran dokumen lama (`storage/documents/memorandum/{id}`) berbeda dengan standar baru (`attachments/{id}`), menyebabkan sistem memicu peringatan fallback.
4. **Inkonsistensi Tampilan UI:** Posisi tombol ekspor melompat/terlambat render, spasi chevron submenu sidebar menempel pada scrollbar browser, serta angka badge counter di sidebar/navbar tidak sinkron dengan jumlah dokumen pada tabel.

---

## 2. Analisis Fondasi: 3 Era Dokumen di SIPADI

Untuk menyelesaikan masalah ini secara tuntas tanpa merusak data lampau maupun data yang akan datang, sistem memetakan 3 era karakteristik dokumen:

```
+---------------------------------------------------------------------------------------------------+
| ERA 1: Dokumen Legacy (Awal Sistem)                                                              |
| * Identifikasi: Berbasis `karyawan_id` & `jabatan_id` polos (tanpa penugasan / assignment).       |
| * Kondisi: Tidak memiliki kolom `assignment_id` di database.                                      |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  v
+---------------------------------------------------------------------------------------------------+
| ERA 2: Dokumen Transisi & Mutasi (Evolusi Menengah)                                              |
| * Identifikasi: Mulai tercatat `assignment_id` pada tabel transaksi.                              |
| * Kondisi: Muncul status `tidak_aktif` pada penugasan DEFINITIF lama dan PLH yang telah selesai.  |
| * Isu Kunci: Dokumen sempat "hilang" di UI jika controller memfilter kaku `status = 'aktif'`.    |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  v
+---------------------------------------------------------------------------------------------------+
| ERA 3: Dokumen Baru & Masa Depan (Standar Modern SIPADI)                                         |
| * Identifikasi: Full Assignment-First (`assignment_id`, `tb_assignment_type`, rentang waktu).    |
| * Kondisi: Snapshot lengkap jabatan, tipe penugasan (Definitif/PLH/PLT), tanggal mulai & selesai. |
+---------------------------------------------------------------------------------------------------+
```

---

## 3. Dua Prinsip Fondasi: Kepemilikan Dokumen vs Kelanjutan Jabatan

Sistem tata naskah dinas elektronik SIPADI memisahkan dua hak akses utama secara presisi:

```mermaid
flowchart LR
    subgraph P1["PRINSIP 1: Portofolio Historis Pegawai"]
        direction TB
        EHP["Employee Historical Portfolio"]
        EHP --> H1["Melekat pada KARYAWAN_ID seumur hidup"]
        EHP --> H2["Hak Akses: BACA / MONITORING ARSIP"]
        EHP --> H3["Mencakup Definitif Lama + PLH/PLT Selesai"]
    end

    subgraph P2["PRINSIP 2: Operasional Kursi Jabatan"]
        direction TB
        SO["Successor Operasional"]
        SO --> O1["Melekat pada KURSI JABATAN aktif saat ini"]
        O2["Batas Temporal: Dokumen Masuk >= tanggal mulai_at"]
        SO --> O2
        O3["Hak Akses: AKSI BARU (Tandatangan/Paraf/Disposisi Baru)"]
        SO --> O3
    end
```

### 3.1. Hak Rekam Jejak Pegawai (*Employee Historical Portfolio*)
* **Definisi:** Seluruh naskah dinas, surat keluar, memorandum, dan lembar disposisi yang pernah dibuat, diperiksa, diparaf, atau disetujui oleh seorang pegawai (baik dalam kapasitas penugasan **Definitif**, **PLH**, maupun **PLT**) adalah **rekam jejak kinerja sah** pegawai tersebut.
* **Cakupan Akses:** Pegawai tetap berhak melihat, membaca, dan mengunduh dokumen-dokumen tersebut di menu Arsip / Dokumen Masuk / Riwayat Proses, kendati ia telah berpindah divisi atau penugasan PLH-nya telah selesai.

### 3.2. Hak Operasional Kursi Jabatan (*Successor / Pejabat Pengganti*)
* **Definisi:** Pejabat baru yang menduduki suatu kursi jabatan berhak memproses naskah dinas operasional yang masuk ke unit kerja tersebut.
* **Batas Temporal Sah (*Temporal Boundary*):** Pejabat baru hanya memproses dokumen masuk yang terbit sejak tanggal ia aktif menjabat (`mulai_at`). Naskah yang menjadi tanggung jawab hukum pejabat lama tidak boleh dipalsukan/diambil alih tanpa prosedur serah terima resmi.

---

## 4. Arsitektur Solusi: Model Akses 3 Lapis (*Hierarchical Fallback Access*)

Arsitektur ini memastikan setiap permintaan data (*read query*) melewati validasi hierarkis:

```mermaid
flowchart TD
    Req["Request Permintaan Dokumen di UI"] --> L1{"1. Dokumen Memiliki Assignment ID?"}
    
    L1 -- "YA (Era Baru & Transisi)" --> C1["Query Seluruh Riwayat Penugasan Karyawan<br/>(Semua tb_jabatan_assignment milik karyawan_id:<br/>Definitif Aktif/Nonaktif, PLH, PLT)"]
    L1 -- "TIDAK (Era Legacy Lama)" --> C2["Fallback ke karyawan_id / jabatan_id murni<br/>(Dokumen Era 1 Tetap Tampil 100%)"]
    
    C1 --> L2{"2. Apakah User Bertindak Sebagai Sekretaris?"}
    C2 --> L2
    
    L2 -- "YA" --> S1["Periksa tb_hirarki Atasan Aktif:<br/>- Surat Kedinasan: Dampingi Atasan Aktif<br/>- Surat Broadcast: Khusus Personal Sekretaris Saja"]
    L2 -- "TIDAK" --> S2["Tampilkan Berdasarkan Portofolio Personal Pegawai"]
    
    S1 --> Final["Hasil Dokumen Ditampilkan di UI Presisi & Aman"]
    S2 --> Final
```

### Rincian 3 Lapisan:
1. **Lapisan 1 (Assignment-First & Multi-Assignment Scope):**
   Sistem mengumpulkan seluruh ID penugasan yang pernah dimiliki oleh user (`allUserAssignmentIds`):
   ```php
   $assignmentIds = $user->jabatanAssignments()->pluck('id')->all();
   ```
   Query mencakup penugasan Definitif saat ini, Definitif lama (sebelum mutasi), dan PLH/PLT non-aktif.
2. **Lapisan 2 (Legacy Fallback Access):**
   Untuk data lama yang kolom `assignment_id`-nya bernilai `NULL`, sistem mencocokkan ke kolom `pembuat_id`, `pemeriksa_id`, atau `penandatangan_id` (`karyawan_id`).
3. **Lapisan 3 (Secretary Companion Isolation):**
   Sekretaris hanya membaca dokumen dinas milik atasan yang sedang aktif didampingi via `tb_hirarki`. Khusus surat edaran/broadcast umum, status baca diisolasi murni ke akun personal sekretaris agar tidak terpengaruh status baca atasan.

---

## 5. Matriks Harmonisasi UI & Solusi Bebas Bug

| Modul / Komponen UI | Potensi Masalah Lama | Solusi Fondasi Terapan | Status Uji |
| :--- | :--- | :--- | :---: |
| **Index List Kotak Proses** | Dokumen hilang saat user dimutasi atau role PLH berakhir. | Query diubah menggunakan array seluruh assignment ID karyawan (`$userAssignmentIds`). | **PASSED** |
| **Lampiran Dokumen Lama** | Peringatan file fisik tidak ditemukan akibat perbedaan subfolder path. | `StoragePathService::candidateRelativePaths` memeriksa format `attachments/{id}`, `{id}`, dan `dokumen/{id}`. | **PASSED** |
| **Tombol Export (Excel & PDF)** | Tombol melompat atau tidak muncul karena render lambat DataTables. | Tombol distandarisasi secara statis pada **Card Header** di samping judul dan filter pencarian. | **PASSED** |
| **Dropdown Sidebar Submenu** | Chevron panah kanan menempel atau tertutup scrollbar browser. | Penambahan rule CSS `.nav-sidebar .nav-link .right { margin-right: 18px !important; }`. | **PASSED** |
| **Badge Counter Sidebar/Navbar** | Angka badge merah tidak sinkron dengan jumlah dokumen di tabel. | Query notifikasi di `NotificationService` disamakan persis dengan filter query controller. | **PASSED** |

---

## 6. Verifikasi & Bukti Pengujian Nyata (Data Riil)

Pengujian dilakukan langsung pada database lokal/staging tanpa memanipulasi data:

1. **Kasus Mutasi Riil - Sdr. Yogi Hendaya (Karyawan ID 43):**
   - Riwayat mutasi: 6 kali penugasan (Staff $\rightarrow$ SPV $\rightarrow$ AVP).
   - Hasil uji: Dokumen Memorandum Masuk tampil **976 dokumen** (876 dokumen arsip lama berhasil dipulihkan). Disposisi Surat tampil **134 dokumen** (117 dokumen lama pulih).
2. **Kasus Penugasan Sementara PLH - Sdr. Yuris Satria Herlambang (Karyawan ID 34):**
   - Kasus: Memo ID 1364 tersangkut di penugasan PLH non-aktif (Assignment ID 853).
   - Hasil uji: Memo ID 1364 **berhasil kembali muncul** di daftar *Persetujuan Pemeriksa*, badge notifikasi bernilai 3 (100% akurat).
3. **Kasus Penugasan Bpk. Agus Suharjono (Karyawan ID 60):**
   - Hasil uji: Dokumen Surat Tugas ID 16 & 25 kembali tampil di menu Persetujuan, badge notifikasi bernilai 2.
4. **Keamanan User Lama (Non-Mutasi):**
   - Bagi pengguna yang hanya memiliki 1 jabatan definitif aktif, array assignment hanya memuat 1 elemen tunggal, sehingga query menghasilkan output yang identik dengan sebelumnya tanpa ada kebocoran data.

---

## 7. Standar Arsitektur Penyajian Tabel Memorandum & Kotak Proses (SSOT Hibrida Cerdas)

Untuk memberikan kenyamanan maksimal bagi pengguna tanpa jeda loading berkedip di tabel, ditetapkan standar **SSOT Hibrida Cerdas (*Pre-Rendered Blade + DataTables DeferLoading*)** yang kini mencakup seluruh lini tabel **Memorandum** dan **Kotak Proses**:

### 7.1. Cakupan Modul Memorandum:
1. **Memorandum Masuk** (`memorandum.masuk`)
2. **Memorandum Keluar** (`memorandum.keluar`)
3. **Tembusan Memorandum** (`memorandum.tembusan`)
4. **Tembusan Disposisi Memorandum** (`memorandum.tembusan.disposisi`)
5. **Disposisi Masuk Memorandum** (`memorandum.disposisi.masuk`)
6. **Disposisi Keluar Memorandum** (`memorandum.disposisi.keluar`)

### 7.2. Cakupan Modul Kotak Proses:
1. **Kotak Proses -> Surat Keluar:**
   - *Draft*: Server-Side Blade (`@foreach`) + Client-Side DataTables (Instan).
   - *Persetujuan*: Server-Side Blade (`@foreach`) + Client-Side DataTables (Instan).
   - *Finalisasi*: Server-Side Blade (`@foreach`) + Client-Side DataTables (Instan).
   - *Status*: **SSOT Hibrida Cerdas** (*Pre-Rendered Blade + DataTables DeferLoading*).
2. **Kotak Proses -> Memorandum:**
   - *Draft*: **SSOT Hibrida Cerdas** (*Pre-Rendered Blade + DataTables DeferLoading*).
   - *Persetujuan*: Server-Side Blade (`@foreach`) + Client-Side DataTables (Instan).
   - *Finalisasi*: Server-Side Blade (`@foreach`) + Client-Side DataTables (Instan).
   - *Status*: **SSOT Hibrida Cerdas** (*Pre-Rendered Blade + DataTables DeferLoading*).
3. **Kotak Proses -> Surat Tugas:**
   - *Draft, Persetujuan, Finalisasi, Status*: Server-Side Blade (`@foreach`) + Client-Side DataTables (Instan).
4. **Kotak Proses -> Surat Masuk:**
   - *Status*: Server-Side Blade (`@foreach`) + Client-Side DataTables (Instan).

### 7.3. Spesifikasi Teknis SSOT:
* **Initial Page Load (Non-AJAX GET):**
  - Controller mengeksekusi `build[Modul]Data($request)` untuk mengambil 10 baris pertama.
  - Data dioper ke view Blade (`initialRows`, `recordsTotal`, `recordsFiltered`).
  - View Blade langsung merender 10 baris HTML pada elemen `<tbody id="...">`.
  - DataTables diinisialisasi dengan konfigurasi `deferLoading: [recordsFiltered, recordsTotal]`.
  - **Dampak UX:** Begitu menu sidebar diklik, 10 dokumen pertama tampil seketika bersamaan dengan layout halaman tanpa memicu kartu animasi loader.
* **Secondary Interactions (AJAX GET):**
  - Saat pengguna berpindah halaman (Page 2, 3), mengetik pencarian di kolom Search, atau memilih filter Aksi/Tanggal, DataTables mengeksekusi request AJAX ke controller.
  - Controller mengembalikan `JsonResponse` dengan format standar `{ draw, recordsTotal, recordsFiltered, data }`.
  - **Dampak UX:** Pindah halaman dan pencarian berjalan mulus tanpa reload halaman penuh (*no full page refresh*).
* **Zero Database Mutation:**
  - 100% perbaikan arsitektur di layer presentasi (Controller dan Blade View).

---

## 8. Kesimpulan & Komitmen Sistem

Dokumen PRD ini mengunci kesepakatan bahwa arsitektur SIPADI:
1. **Mengakui hak arsip seumur hidup pegawai** atas dokumen yang pernah diprosesnya.
2. **Menjaga kelangsungan operasional suksesor jabatan baru** dengan batas temporal yang tegas.
3. **Mendukung 3 era dokumen secara harmonis** tanpa pernah melakukan manipulasi/perubahan struktur database (*Zero Database Mutation*).
4. **Menjamin stabilitas antarmuka pengguna (UI)** bebas dari bug layout, tombol hilang, atau angka badge yang tidak sinkron.
5. **Menerapkan standar SSOT Hibrida Cerdas** di seluruh lini tabel Memorandum dan Kotak Proses untuk kecepatan akses instan dan navigasi yang mulus.
