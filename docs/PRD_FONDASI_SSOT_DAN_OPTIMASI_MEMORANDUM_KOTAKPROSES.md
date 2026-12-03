# DOKUMEN PRD & AUDIT TEKNIS: SSOT, PERBAIKAN ALUR UBAH, DAN OPTIMASI KINERJA MODUL MEMORANDUM & KOTAK PROSES

**Nomor Rilis Patch**: `20261104-SSOT-MEMORANDUM-KOTAKPROSES`  
**Status Basis Data**: **ZERO DATABASE MUTATION** (Tanpa `ALTER TABLE`, Tanpa Migrasi, 100% Menggunakan Struktur dan Kolom Eksisting).  
**Kepatuhan Terminologi**: Menggunakan 100% nomenklatur resmi SIPADI (**Memorandum**, **Kotak Proses**, **Pemeriksa Memorandum**, **Penandatangan Memorandum**, **Disposisi Memo**, **Tembusan Memo**).  
**Pemisahan Berkas**: Berkas perbaikan modul Memorandum & Kotak Proses ini **100% terpisah dari berkas perbaikan Modul Surat**.

---

## 1. LATAR BELAKANG & KEBUTUHAN PENGGUNA

1. **Penyederhanaan Tujuan Rekam Memorandum (*Zero-Custom Policy*)**:
   * Menghilangkan kotak teks bebas `Kepada (custom)` yang membingungkan.
   * Menggantikannya dengan 1 opsi resmi di dalam *dropdown* Kepada:  
     **`Seluruh Pegawai PT Sang Hyang Seri`** (Internal value: `ALL_EMPLOYEE_SHS`).
2. **Perbaikan Tombol Ubah pada Seluruh Siklus Alur Kerja (*Workflow Lifecycle*)**:
   * Memastikan tombol **Ubah** (Perihal, Sifat, Kepada, Tembusan, Pemeriksa, Penandatangan, Isi Memo, dan Lampiran) tetap **aktif dan dapat digunakan oleh Pembuat** pada tahapan:
     * Status **Draft**
     * Status **Menunggu Persetujuan** (Pemeriksaan)
     * Status **Revisi** (Perlu Perbaikan)
     * Status **Menunggu TTD** (Finalisasi Penandatanganan)
   * Tombol Ubah **baru dikunci mutlak (read-only)** saat status memorandum telah resmi menjadi **`Selesai`** (sudah disetujui/disahkan Penandatangan) atau **`Batal`**.
3. **Optimasi Kinerja Index List pada Data Ribuan (Prinsip SSOT Pure Read)**:
   * Mengatasi kendala layar berat/lambat (*performance bottleneck*) saat data bertambah hingga ribuan baris pada daftar tabel Memorandum dan Kotak Proses.

---

## 2. HASIL AUDIT TEKNIS KINERJA (KENAPA BERAT DI RIBUAN DATA?)

Berdasarkan audit pada `Kotakproses\MemorandumController.php`, `Kotakproses\Memorandum\MemoApprovalController.php`, dan `Memorandum\MemorandumController.php`, ditemukan 3 akar masalah penyebab beban berat:

### A. Akar Masalah 1: Ketiadaan Server-Side Pagination (Client-Side Rendering Berat)
* **Lokasi**: 
  * `kotakProsesKonseptor()` pada rute `memorandum/proses-saya` (menu Kotak Proses -> Memorandum -> Draft/Proses Saya).
  * `pemeriksa()` pada rute `memorandum/pemeriksa` (menu Kotak Proses -> Memorandum -> Pemeriksa).
  * `penandatangan()` pada rute `memorandum/penandatangan` (menu Kotak Proses -> Memorandum -> Penandatangan).
* **Mekanisme yang Berjalan Saat Ini**:
  * Controller memanggil `->get()` tanpa batas (*unlimited rows*).
  * Ribuan data memorandum dan approval dimuat sekaligus ke memori PHP, lalu di-render ke ratusan/ribuan elemen HTML `<tr>` di Blade.
  * Browser pengguna dipaksa merender dan mem-parsing seluruh tag DOM tersebut melalui Javascript DataTables client-side, menyebabkan browser *freeze* atau lambat.

### B. Akar Masalah 2: Pemfilteran & Sorting In-Memory di PHP (Spike Memori)
* **Lokasi**: `MemoApprovalController.php` baris 90–100 dan 432–443.
* **Mekanisme yang Berjalan Saat Ini**:
  * Controller menjalankan kueri dengan 10 *eager-loaded relationships*, menarik semua data ke memori, lalu melakukan `->filter(...)` dan `->sort(...)` manual menggunakan PHP collection.
  * Setiap penambahan 1.000 data melipatgandakan penggunaan RAM PHP hingga ratusan Megabyte.

### C. Akar Masalah 3: Eager Loading Berlebihan (*Over-Fetching Relations*)
* **Lokasi**: `statusQuery` pada `Kotakproses\MemorandumController.php` baris 1737–1753.
* **Mekanisme yang Berjalan Saat Ini**:
  * Kueri memuat hingga **13 relasi bersarang** (*nested relations*), termasuk relasi aktor, riwayat, dan penandatangan.
  * Saat DataTables menghitung jumlah total data (`count(*)`), kueri relasi yang kompleks dijalankan berulang kali.

---

## 3. RANCANGAN SOLUSI STANDAR SSOT (ZERO DATABASE MUTATION)

### Solusi 1: Dropdown Kepada Tunggal (Selaras dengan Surat Keluar)
1. Hapus textarea `tujuan_memo_custom` pada berkas `resources/views/rekam/memorandum/create.blade.php`.
2. Sisipkan opsi pertama pada *dropdown* Kepada:
   `<option value="ALL_EMPLOYEE_SHS">-- Seluruh Pegawai PT Sang Hyang Seri --</option>`.
3. Pada `RekamMemorandumController.php`:
   * Jika nilai `ALL_EMPLOYEE_SHS` dipilih, simpan ke kolom `kepada_custom` dengan string resmi: `"Seluruh Pegawai PT Sang Hyang Seri"`.
   * Kolom database `kepada_custom` yang sudah ada tetap dipakai tanpa perlu modifikasi struktur DB.

### Solusi 2: Restorasi Hak Ubah Pembuat Memo Selama Belum Selesai
1. Di `app/Http/Controllers/Kotakproses/MemorandumController.php`:
   * Hapus pembatasan kaku `$context` di baris 299 (`in_array($context, ['draft', 'persetujuan', 'finalisasi'], true)`). Pembuat memo berhak mengedit baik saat memo dibuka dari menu draft, kotak proses, status, maupun memorandum keluar.
   * Perbarui method `canEditMemoMetadata`:
     * Masukkan status `Memo::STATUS_MENUNGGU_TTD` ke dalam status yang diizinkan untuk diubah.
     * Hapus penguncian prematur `! semuaPemeriksaDisetujui($memo)`. Selama status belum `selesai` dan belum `batal`, pembuat tetap boleh mengedit.
2. Di `resources/views/kotakproses/memorandum/show.blade.php`:
   * Perbarui variabel `$canEditMemo` agar selaras: aktif pada status `draft`, `menunggu_persetujuan`, `revisi`, dan `menunggu_ttd`.

### Solusi 3: Optimasi Kinerja SSOT Pure Read & Server-Side DataTables
1. **Server-Side Pagination (LIMIT & OFFSET)**:
   * Ubah endpoint `kotakProsesKonseptor`, `pemeriksa`, dan `penandatangan` agar mendukung respon JSON DataTables dengan parameter `start` dan `length` (default 10 baris).
   * Database hanya mengambil 10 baris data yang sedang dilihat di layar, bukan ribuan data sekaligus.
2. **Rampingkan Relasi (*Slim Eager Loading*)**:
   * Hanya muat relasi yang ditampilkan pada kolom tabel (misal nama pembuat, perihal, status approval).
3. **Pure Read Decoupled from Mutation**:
   * Proses pembacaan tabel index bersifat murni (*pure read*), tidak memicu kueri tulis/update, dan tidak melakukan sorting in-memory yang berat.

### Solusi 4: Standarisasi Penanganan Lampiran Memorandum (Direct File Stream)
1. **Penyajian Berkas Fisik Murni (Pure Binary Stream)**:
   * Pada `previewLampiran` di `app/Http/Controllers/Kotakproses/MemorandumController.php`:
     * Deteksi eksistensi berkas fisik asli melalui `StoragePathService::resolveExistingAbsolutePath($lampiran->path_file)`.
     * **Jika berkas fisik ada di disk**:
       * Saat diakses pengguna dari tautan lampiran (yang bertarget tab baru / `target="_blank"`), sistem langsung menyajikan berkas secara biner murni via `response()->file($absolutePath, ['Content-Disposition' => 'inline; filename="...'])`.
       * Tidak menggunakan wrapper iframe tampilan dashboard SIPADI untuk mencegah rekursi tampilan peramban (*hall of mirrors*).
       * Jika diakses dengan parameter `?download=1`: sistem langsung mengunduh berkas fisik asli via `response()->download(...)`.
2. **Pencegahan Error 404/500 jika File Fisik Belum Ada di Lokal**:
   * Jika berkas fisik lampiran belum tersalin ke komputer lokal (`$fileExists === false`):
     * Sistem secara anggun melakukan `redirect()->back()->with('warning', 'File fisik lampiran (...) belum tersedia di penyimpanan lokal.')`.
     * Mencegah aplikasi melempar halaman 404/500.
3. **Keamanan Download Lampiran ZIP**:
   * Pada `downloadLampiranZip`: jika di komputer lokal belum ada file fisik yang tersalin sama sekali (0 file valid), sistem secara aman mengembalikan notifikasi informasi tanpa membuat file zip rusak/kosong.

### Solusi 5: Penyelarasan Validasi Assignment Pemeriksa & Visibilitas Tombol Detail
1. **Toleransi Riwayat/Multi-Assignment pada Validasi Pemeriksa**:
   * Pada `MemoPemeriksaChainService::assertUserIsActivePemeriksa()`:
     * Jika `$targetAssignmentId > 0` dan tidak sama persis dengan `$assignmentId` aktif di sesi, sistem memeriksa apakah `$targetAssignmentId` merupakan salah satu assignment sah milik user (`karyawan_id`).
     * Mencegah pelemparan HTTP 403 (*"belum dapat diproses"*) pada dokumen lama/historis atau pejabat dengan rangkap jabatan (Plt/Plh/Definitif).
2. **Penyelarasan Visibilitas Tombol Setujui di Halaman Detail**:
   * Pada `resources/views/kotakproses/memorandum/show.blade.php`:
     * Penyelarasan kondisi `$canActAsActivePemeriksa` dan `$currentUserPemeriksaRow` agar konsisten dengan `assertUserIsActivePemeriksa()`.
     * Tombol aksi persetujuan tetap tampil bagi pemeriksa yang sah tanpa terblokir perbedaan nomor assignment historis.

### Solusi 6: Dekluterisasi Tampilan Modal Ubah Memorandum (Clean UI)
1. **Pembersihan Teks Subtitle Bantu yang Ramai**:
   * Hapus elemen `<small class="text-muted">` di bawah judul seksi pada:
     * `modal-pemeriksa.blade.php`
     * `modal-kepada.blade.php`
     * `modal-tembusan.blade.php`
     * `modal-penandatangan.blade.php`
   * Menghasilkan tampilan modal yang bersih, lapang, dan fokus pada daftar pilihan pegawai/pejabat.

---

## 4. TAHAPAN EKSEKUSI KERJA

* [x] **Tahap 1**: Audit tuntas dan dokumentasi PRD terpadu (Pilar 1 s/d Pilar 6).
* [x] **Tahap 2**: Implementasi Dropdown Kepada Tunggal (*Zero-Custom Policy*) pada Rekam Memorandum.
* [x] **Tahap 3**: Implementasi Penyelarasan Hak Ubah Pembuat Memorandum di Controller dan Tampilan Detail.
* [x] **Tahap 4**: Implementasi Optimasi Kinerja SSOT Server-Side DataTables pada Kotak Proses & Memorandum.
* [x] **Tahap 5**: Implementasi Penanganan Lampiran Memorandum Anti-404 Lokal & Aman Server.
* [x] **Tahap 6**: Implementasi Penyelarasan Validasi Assignment Pemeriksa & Dekluterisasi Modal.
* [x] **Tahap 7**: Uji coba lokal komprehensif (Verifikasi performa, alur ubah, dropdown, lampiran, & approval).
* [x] **Tahap 8**: Pembuatan paket berkas patch terpisah:  
  `patch_KUMULATIF_SSOT_MEMORANDUM_DAN_KOTAKPROSES_20261104.zip` (disertai dokumentasi SSOT).

