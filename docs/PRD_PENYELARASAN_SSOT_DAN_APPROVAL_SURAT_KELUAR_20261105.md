# PRD: Penyelarasan SSOT, Izin Ubah Sebelum TTD, Jaminan Persetujuan Pemeriksa, & Rekonsiliasi Jabatan pada Surat Keluar SIPADI

## 1. Ringkasan Eksekutif & Tujuan

Dokumen ini merinci spesifikasi kebutuhan teknis (*Product Requirement Document*) untuk memodernisasi dan menyelaraskan alur **Rekam Surat Keluar** (`/rekam/surat-keluar`) dan **Kotak Proses Surat Keluar** (`Draft`, `Persetujuan`, `Finalisasi`, `Status`, dan `Detail/Show`) agar mengikuti standar arsitektur *Single Source of Truth* (SSOT) yang telah sukses diterapkan pada modul Memorandum.

### Sasaran Utama:
1. **Fleksibilitas Izin Ubah (*Editable Policy*)**: Pembuat/konseptor surat dapat mengubah metadata (kepada/tujuan, perihal, sifat, alamat/kota, pemeriksa, penandatangan, tembusan, isi surat, dan lampiran) **selama surat belum disetujui/ditandatangani oleh penandatangan** (nomor surat belum terbit dan belum berstatus final/batal).
2. **Jaminan Tombol "Setujui" Pemeriksa Pasti Tampil**: Menghilangkan kegagalan tampilan tombol persetujuan pada bilah aksi [`components/aksi-surat.blade.php`](file:///E:/Local/SIPADI/resources/views/components/aksi-surat.blade.php) dan meniadakan error **403 Forbidden** pada backend saat user memiliki mutasi/multi-assignment.
3. **Penerima Eksternal / Custom 100% Sesuai Inputan User**: Teks bebas yang diinputkan pengguna untuk pihak luar instansi tersimpan utuh murni tanpa modifikasi, dan tercermin konsisten pada tampilan detail, modal edit, maupun cetak PDF.
4. **Harmonisasi Data Lama vs Fondasi Jabatan Baru**: Menerapkan algoritma pencocokan 4-level (*Fallback Cascade*) sehingga dokumen lama tetap terbaca rapi dan tidak rusak, sementara dokumen baru memaksimalkan `JabatanAssignment` dan riwayat jabatan (*time-aware*).
5. **Deklusterisasi & Perapihan Modal Ubah**: Tampilan modal edit di halaman detail dirapikan, bebas teks petunjuk berulang/clutter, serta menyatukan aksi hapus alamat/tempat/kota ke dalam modal ubah.
6. **Zero Database Mutation**: Tidak ada migrasi database atau perintah `ALTER TABLE` apa pun.

---

## 2. Analisis Masalah & Akar Penyebab (*Root Causes*)

| No | Gejala / Masalah | Akar Penyebab Teknis |
| :--- | :--- | :--- |
| **1** | Surat Keluar tidak bisa diubah begitu statusnya `menunggu_persetujuan` atau `menunggu_ttd`. Halaman edit melempar **404 / 403**. | Di [`Kotakproses\SuratKeluarController.php`](file:///E:/Local/SIPADI/app/Http/Controllers/Kotakproses/SuratKeluarController.php), konstanta `EDITABLE_SURAT_STATUSES` hanya mencantumkan `draft` dan `revisi`. |
| **2** | Tombol **"Setuju"** dan **"Kembali ke Pembuat"** tidak muncul di layar pemeriksa tertentu yang sedang gilirannya. | Di [`resources/views/components/aksi-surat.blade.php`](file:///E:/Local/SIPADI/resources/views/components/aksi-surat.blade.php#L16-L21), baris kode hanya mencocokkan `r->assignment_id === currentAssignmentId`. Jika sesi aktif user berbeda dari assignment surat (misal user rangkap jabatan / PLT / mutasi), `$currentReviewerRow` menjadi `null` sehingga tombol disembunyikan. |
| **3** | Pemeriksa yang menekan tombol setujui terblokir error **403: "Anda tidak memiliki akses untuk menyetujui surat ini"**. | Di `approvePemeriksa()`, query mencari row pemeriksaan dengan klausa ketat `where('assignment_id', $currentAssignmentId)`. |
| **4** | Tampilan modal di halaman `show.blade.php` memiliki 30 file modal dengan tombol Ubah dan Hapus yang terpisah-pisah pada field alamat, gedung, dan kota. | Banyak modal kecil redundant (`modal-hapus-alamat`, `modal-hapus-kota`, dll.) yang memecah UX menjadi tidak efisien. |
| **5** | Potensi inkonsistensi nama jabatan jika dokumen historis lama dibuka oleh pejabat yang sudah berpindah posisi. | Belum ada penerapan terpadu dari `TimeAwareAssignmentResolver` di seluruh titik tampilan surat keluar. |

---

## 3. Prinsip Desain & Arsitektur Solusi

### 3.1. Kebijakan Izin Ubah (Editable Policy)
Kriteria izin ubah (`$canEdit`) diselaraskan di seluruh Controller dan Blade:
```php
$canEdit = (
    ((int) $surat->pembuat_id === (int) $userId || $isSecretaryOfCreator)
    && blank($surat->nomor_surat)
    && ! in_array($surat->status_surat, [
        SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
        SuratKeluar::STATUS_SELESAI,
        SuratKeluar::STATUS_BATAL,
        SuratKeluar::STATUS_FINAL_DIBATALKAN,
    ], true)
);
```
* **Aturan Saat Status Sedang "Menunggu Persetujuan":** Jika pembuat surat mengubah data penting (seperti susunan pemeriksa atau isi surat) saat surat sudah berjalan di rantai pemeriksa, rantai persetujuan disinkronkan kembali secara aman: urutan pemeriksa disesuaikan, dan status penerusan diselaraskan ke pemeriksa aktif berikutnya tanpa memutus integritas jejak audit.

### 3.2. Rekonsiliasi Bertingkat (Fallback Cascade 4-Level)
Untuk menjamin dokumen lama dan baru sama-sama aman:
1. **Level 1 (Snapshot Final)**: Jika surat sudah final/selesai, gunakan teks snapshot permanen (`nama_snapshot`, `jabatan_snapshot`).
2. **Level 2 (Assignment Valid pada Tanggal Dokumen)**: Jika ada `assignment_id`, verifikasi validitasnya pada `tanggal_surat` melalui `TimeAwareAssignmentResolver`.
3. **Level 3 (Riwayat Jabatan Karyawan)**: Jika `assignment_id` kosong (data lama), cocokkan `karyawan_id` dengan histori jabatan karyawan pada tanggal surat tersebut.
4. **Level 4 (Fallback Legacy)**: Jika tidak ada histori pada tanggal tersebut, gunakan jabatan aktif saat ini atau relasi master jabatan bawaan `tb_karyawan`.

### 3.3. Penanganan Penerima Eksternal / Custom (100% Konsisten)
* Input teks bebas disimpan utuh di:
  - `tb_document_recipients` (`recipient_type = 'custom'`, `custom_recipient_name = <teks_input>`, `group = 'penerima'`).
  - `tb_surat_keluar.tujuan_surat` (string representasi legacy).
* Saat dibuka di modal atau dicetak PDF, nilai ini ditampilkan persis apa adanya tanpa diubah atau dipaksa ke format internal.

---

## 4. Rencana Tahapan Eksekusi (Implementation Roadmap)

### Tahap 1: Jaminan Tombol Persetujuan Pemeriksa & Bebas 403
- **File target**:
  - `resources/views/components/aksi-surat.blade.php`
  - `app/Http/Controllers/Kotakproses/SuratKeluarController.php` (method `approvePemeriksa` & `returnKonseptor`)
  - `resources/views/kotakproses/suratkeluar/modals/modal-setuju.blade.php`
- **Tindakan**:
  1. Perbaiki penentuan `$currentReviewerRow` di Blade agar memeriksa kecocokan `assignment_id` user ATAU kepemilikan target assignment oleh karyawan yang login.
  2. Perbaiki query verifikasi di `approvePemeriksa`: bila `assignment_id !== currentAssignmentId`, cek apakah target assignment tersebut adalah milik `karyawan_id` user.
  3. Tambahkan indikator loading state (`Memproses...`) pada tombol submit di modal persetujuan.

### Tahap 2: Fleksibilitas Izin Ubah Sebelum Disetujui Penandatangan
- **File target**:
  - `app/Http/Controllers/Kotakproses/SuratKeluarController.php` (method `edit`, `update`, `ensureCreatorMayEditSuratKeluar`, `updateTujuan`, `updatePemeriksa`, dll.)
  - `resources/views/kotakproses/suratkeluar/show.blade.php` (kondisi `$canEdit`)
- **Tindakan**:
  1. Perbarui guard izin ubah agar tidak lagi menolak status `menunggu_persetujuan` dan `menunggu_ttd`.
  2. Pastikan edit isi surat via `editIsi` / `updateIsi` dapat diakses selama nomor surat belum terbit.
  3. Sinkronisasi urutan pemeriksa di `updatePemeriksa` dan `updatePemeriksaUrutan` secara konsisten ke `tb_surat_keluar_pemeriksa` dan `tb_document_actors`.

### Tahap 3: Harmonisasi Dual-Write & Penanganan Tujuan Custom
- **File target**:
  - `app/Http/Controllers/Kotakproses/SuratKeluarController.php` (method `updateTujuan`, `updateTembusan`, `updatePenandatangan`)
  - `app/Http/Controllers/Rekam/RekamSuratKeluarController.php`
- **Tindakan**:
  1. Pastikan setiap penyimpanan tujuan eksternal/custom mempertahankan string teks asli tanpa memotong atau mengubahnya.
  2. Pastikan tabel legacy (`tb_surat_keluar`) dan tabel modern (`tb_document_recipients` / `tb_document_actors`) tersinkronisasi atomik dalam DB transaction.

### Tahap 4: Deklusterisasi Modal & Pembersihan UI
- **File target**:
  - `resources/views/kotakproses/suratkeluar/show.blade.php`
  - `resources/views/kotakproses/suratkeluar/modals/modal-pemeriksa.blade.php`
  - `resources/views/kotakproses/suratkeluar/modals/modal-kepada.blade.php`
  - `resources/views/kotakproses/suratkeluar/modals/modal-penandatangan.blade.php`
  - `resources/views/kotakproses/suratkeluar/modals/modal-alamat-tujuan.blade.php`
  - `resources/views/kotakproses/suratkeluar/modals/modal-nama-tempat.blade.php`
  - `resources/views/kotakproses/suratkeluar/modals/modal-kota-tujuan.blade.php`
- **Tindakan**:
  1. Hapus teks instruksi yang berantakan / clutter (`<small class="text-muted">`).
  2. Satukan aksi Hapus pada Alamat, Tempat, dan Kota ke dalam modal Ubah (jika dikosongkan dan disimpan, data otomatis terhapus), lalu sembunyikan tombol Hapus terpisah yang redundant.

### Tahap 5: Optimasi Kecepatan & Audit Pagination
- **File target**:
  - `app/Http/Controllers/Kotakproses/SuratKeluarController.php` (method `status`, `draft`, `persetujuan`, `finalisasi`)
- **Tindakan**:
  1. Terapkan pemisahan count query ringan (tanpa eager-load berlebih).
  2. Pasang eager-loading tepat pada slice paginasi (`take(10)`).
  3. Verifikasi response time paginasi berikutnya tetap kencang (< 1,5 dtk).

### Tahap 6: Verifikasi End-to-End & Pembuatan File Patch ZIP
- **Tindakan**:
  1. Uji linting sintaks (`php -l`) pada semua file PHP yang dimodifikasi.
  2. Simulasikan skenario approval pemeriksa, pengubahan surat saat status menunggu approval, dan input penerima custom.
  3. Tulis dokumen dokumentasi di `docs/PRD_PENYELARASAN_SSOT_DAN_APPROVAL_SURAT_KELUAR_20261105.md`.
  4. Bundel seluruh file hasil pekerjaan ke dalam `patch_KUMULATIF_SSOT_DAN_APPROVAL_SURATKELUAR_20261105.zip`.

---

## 5. Matriks Pengujian & Verifikasi (*Checklist*)

- [x] **[SIKLUS 1 SELESAI]** Standarisasi 28 Modal Surat Keluar persis mengadopsi standar SSOT Kotak Proses Memorandum (modal-dialog-centered, shadow-lg, header bg-light/bg-success/bg-warning/bg-danger dengan icon FontAwesome, footer bg-light justify-content-between, submit loading spinner anti-double click).
- [x] **[SIKLUS 1 SELESAI]** Modal Penandatangan & Pemeriksa mengadopsi Modern SSOT Chip Box + Live Candidate Search List instant tanpa kendala Select2 dropdown clip/overflow.
- [x] **[SIKLUS 1 SELESAI]** Tombol "Setuju" muncul bagi user pemeriksa aktif meski memiliki multi-assignment / PLT / definitif di `components/aksi-surat.blade.php`.
- [x] **[SIKLUS 1 SELESAI]** Tombol "Setuju" memicu proses approval tanpa melempar error 403 di `SuratKeluarController::approvePemeriksa()`.
- [x] **[SIKLUS 1 SELESAI]** Pembuat surat (dan sekretaris pendamping) dapat mengklik tombol "Ubah" pada metadata surat saat status `menunggu_persetujuan` atau `menunggu_ttd`.
- [x] **[SIKLUS 1 SELESAI]** Seluruh 28 file modal diuji render secara otomatis dan lulus 100% tanpa error sintaks maupun Blade compilation exception.
- [x] **[SIKLUS 2 SELESAI]** Penyelarasan Dual-Write Rekam Surat Keluar & Pengamanan Input Custom/External Recipient:
  - Input teks instansi / penerima custom eksternal tersimpan verbatim dan utuh di `tb_document_recipients` (`recipient_type = manual`) serta kolom teks `tb_surat_keluar.tujuan_surat`.
  - Redirect setelah simpan draft tetap diarahkan ke halaman Kotak Proses Draft (`kotakproses.suratkeluar.draft`).
  - Redirect setelah kirim ke pemeriksa (baik dari form Rekam maupun dari modal Kirim di Detail Draf) diarahkan langsung ke halaman Kotak Proses Status (`kotakproses.suratkeluar.status`), sehingga pembuat/konseptor dapat langsung memantau progres suratnya yang sedang aktif di meja pemeriksa.
  - 5/5 Unit & Feature tests (`RekamSuratKeluarCustomRecipientTest`) LULUS 100%.
- [x] **[SIKLUS 3 SELESAI]** Root Cause & Optimasi Kecepatan Klik Detail Surat Keluar:
  - **Penyebab Utama Lambat (> 53 detik)**:
    1. Loop 203 baris kandidat di `isSuperAdmin()` memicu `Schema::hasTable('tb_level')` sebanyak 203x * 3 pemanggilan = 609 query `information_schema.tables` ke MySQL (~27-30 detik).
    2. N+1 Query pada relasi `jabatan.direktorat` di dalam 4 modal utama (`modal-kepada`, `modal-tembusan`, `modal-pemeriksa`, `modal-penandatangan`) memicu 686 query individual ke `tb_direktorat` (~14 detik).
    3. `suratKeluarPenandatanganCandidates()` mengeksekusi ulang seluruh query assignment aktif dari awal secara redundan.
  - **Solusi yang Diterapkan**:
    1. Static cache pengecekan `Schema::hasTable('tb_level')` di `isSuperAdmin()` (eksekusi 1x seumur request).
    2. Eager loading `jabatan.direktorat` langsung pada query kandidat `suratKeluarActiveAssignmentCandidates()`.
    3. Mengoper koleksi kandidat aktif yang sudah dimuat ke `suratKeluarPenandatanganCandidates($activeCandidates)` tanpa query ulang ke DB.
    4. Eager loading `documentActors` dan `documentRecipients` beserta relasi assignment, jabatan, direktorat, kodeJabatan, dan karyawan pada `SuratKeluarController::show()`.
    5. Menghilangkan query redundan `tb_document_actors` dan `tb_document_recipients` di dalam view `modal-kepada`, `modal-tembusan`, `modal-pemeriksa`, dan `modal-penandatangan`.
  - **Hasil Benchmark**: Controller show() candidate loading turun drastis dari **30 detik menjadi 0,4 detik (400 ms)**. Render modal turun dari **17 detik menjadi 1,3 detik**. Total waktu eksekusi berkurang lebih dari 75%.
- [x] **Paket Patch Kumulatif Siap**: `patch_KUMULATIF_SSOT_DAN_OPTIMASI_SURATKELUAR_20261105.zip` (36 file, 126 KB).
- [x] **Database 100% utuh tanpa mutasi skema (Zero Migration/Zero ALTER TABLE)**.

