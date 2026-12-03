# AGENT GUIDELINE & TECHNICAL SPECIFICATION (REVISED v4)
# Solusi Menyeluruh: Error Simpan Urutan, Dukungan Mix Internal-Custom, Fleksibilitas Urutan Manual vs Otomatis, dan Hierarki Dropdown

Dokumen ini merupakan panduan teknis operasional (*agent instruction*) dan spesifikasi teknis revisi v4 untuk menyelesaikan 3 isu fundamental:
1. Fatal error saat klik "Simpan Urutan" pada modal tujuan dan tembusan (`Cannot access private constant DOCUMENT_TYPE`).
2. Penanganan susunan campuran (*mixed recipients*) antara penerima Internal (Jabatan/Pegawai) dan Custom (Nama Manual).
3. Penyelarasan fleksibilitas urutan manual di modal vs otomatis di PDF (PDF menghormati urutan manual yang telah disimpan tanpa memaksakan auto-sort yang merusak susunan kustom konseptor).
4. Pencegahan false-positive personil staf/asisten (BOD-3 & BOD-4) agar tidak melompat ke jajaran pimpinan BOD-1.

---

## 1. Analisis Akar Masalah Lengkap

### 1.1. Penyebab Error Alert `Urutan tujuan/tembusan surat gagal diperbarui`
- **Penyebab**: Di `Kotakproses\SuratKeluarController.php` baris 3963 dan baris 4272:
  ```php
  ->where('document_type', SuratKeluarEnterpriseProducer::DOCUMENT_TYPE)
  ```
  Konstanta `DOCUMENT_TYPE` di `SuratKeluarEnterpriseProducer.php` dideklarasikan sebagai `private const DOCUMENT_TYPE = 'surat_keluar'`.
  Pemanggilan konstanta `private` dari luar class menyebabkan PHP Fatal Error:
  `Fatal error: Cannot access private constant App\Services\SuratKeluar\SuratKeluarEnterpriseProducer::DOCUMENT_TYPE`
  sehingga transaksi DB selalu rollback dan menghasilkan notifikasi gagal.
- **Solusi**:
  1. Ubah visibilitas di `SuratKeluarEnterpriseProducer.php` menjadi `public const DOCUMENT_TYPE = 'surat_keluar'`.
  2. Di `Kotakproses\SuratKeluarController.php`, gunakan langsung string `'surat_keluar'`.

### 1.2. Penanganan Campuran (Mix Internal & Custom) pada Tujuan Surat
- Saat surat memiliki penerima campuran (misal: No 1 Spv IT internal, No 2 Sdr. Alvi Nur Prasetyo custom):
  - Pada `tb_document_recipients`, keduanya tercatat sebagai baris recipient (`recipient_type = 'assignment'` untuk internal, dan `'manual'` untuk custom).
  - Saat modal mengirimkan `order_ids[]` dan `order_texts[]`, method `updateTujuanUrutan` harus:
    1. Memperbarui kolom `sequence = 1, 2, 3...` pada seluruh baris `tb_document_recipients` (baik assignment maupun manual).
    2. Menghapus dan menulis ulang `tb_penerima_surat_keluar` sesuai urutan campuran tersebut:
       - Jika `recipient_type === 'manual'`: `id_karyawan = null`, `nama_penerima = manual_label`, `jenis_penerima = 'custom'` (atau 'external').
       - Jika `recipient_type === 'assignment'`: `id_karyawan = karyawan_id`, `nama_penerima = display_label`, `jenis_penerima = 'internal'`.
    3. Memperbarui `tb_surat_keluar.tujuan_surat` teks multiline sesuai urutan campuran `$orderTexts`.

### 1.3. Fleksibilitas Manual: Mengapa Susunan Tidak Beraturan (Direktur Operasi di atas Direktur Utama) Ditolak/Kembali ke Semula?
- **Penyebab**: Di `cetak_surat.blade.php`:
  ```php
  $tujuanRowsFinal = $sortPdfSuratKeluarItems(...);
  $tembusanAllInternalSorted = $sortPdfSuratKeluarItems(...);
  ```
  Blade template cetak PDF menerapkan sorting hierarki otomatis secara paksa (*unconditional auto-sort*) menggunakan `$sortPdfSuratKeluarItems()`.
  Meskipun konseptor sudah mengatur di modal bahwa Direktur Operasi berada di atas Direktur Utama, fungsi auto-sort di PDF secara agresif mengembalikan Direktur Utama ke atas karena peringkat rank-nya lebih kecil!
- **Solusi Tepat**:
  - **Secara Default (Saat pembuatan/perekaman)**: Dropdown dan data awal otomatis tersusun rapi sesuai hierarki jabatan (karena kandidat dropdown sudah terurut hierarki).
  - **Saat Konseptor Mengubah Urutan Manual via Modal**: Urutan pilihan konseptor tersimpan rapi di kolom `sequence` tabel `tb_document_recipients` (dan multiline text).
  - **Saat Cetak PDF**: Halaman cetak PDF **menghormati urutan `sequence` yang telah disimpan** (`documentRecipients->sortBy('sequence')`). PDF TIDAK BOLEH memaksakan re-sort `$sortPdfSuratKeluarItems()` jika data penerima sudah memiliki urutan tersimpan. Dengan demikian, jika konseptor sengaja menempatkan Direktur Operasi di atas Direktur Utama, cetakan PDF akan mencetak persis sesuai kehendak konseptor!

### 1.4. Pencegahan Personil Staf/Asisten Melompat ke Jajaran Pimpinan
- Bersihkan akhiran `\s+(pada\s+divisi|pada\s+satuan|pada\s+bagian|pada|bagian)\s+.*$` sebelum regex mencocokkan pimpinan.
- Deteksi peran bawahan (`Personal Assistant`, `Corporate Administration`, `Staff`, `Spv`, `Sekretaris`) lebih dahulu sebelum kata "Director" atau "Secretary" dievaluasi.
- Manfaatkan `tb_lvjabatan.squence_lvjabatan` (BOD = 3, BOD-1 = 4, BOD-2 = 5, BOD-4 = 7, BOD-3 = 8) saat menyortir `JabatanAssignment`.

---

## 2. Rincian Perubahan File

1. **`app/Services/SuratKeluar/SuratKeluarEnterpriseProducer.php`**:
   - `public const DOCUMENT_TYPE = 'surat_keluar';`
   - `public function documentId(SuratKeluar $surat): int`
2. **`app/Http/Controllers/Kotakproses/SuratKeluarController.php`**:
   - Di `updateTujuanUrutan` dan `updateTembusanUrutan`:
     - Ganti referensi private constant dengan `'surat_keluar'`.
     - Dukung pembaruan urutan campuran (assignment + manual) secara utuh pada `tb_document_recipients` (`sequence`), `tb_penerima_surat_keluar`, dan teks `tujuan_surat`.
3. **`resources/views/kotakproses/suratkeluar/pdf/cetak_surat.blade.php`**:
   - Gunakan urutan tersimpan dari `canonicalKepadaList` (`sortBy('sequence')`) dan `canonicalTembusanList` (`sortBy('sequence')`).
   - Jangan menimpa (*override*) urutan tersimpan dengan `$sortPdfSuratKeluarItems()`.
4. **`resources/views/kotakproses/suratkeluar/modals/modal-urutan-tujuan.blade.php` & `modal-urutan-tembusan.blade.php`**:
   - Hapus tombol "Urutkan Sesuai Hierarki Otomatis" dan teks keterangannya.
5. **`app/Support/JabatanOrder.php`**:
   - Bersihkan suffix divisi dan prioritaskan deteksi peran bawahan (`Personal Assistant`, `Admin`, `Staff`, `Spv`).
6. **`app/Http/Controllers/Rekam/RekamSuratKeluarController.php`**:
   - Seragamkan sorting dropdown dengan `JabatanOrder::sortKey()` dan `squence_lvjabatan`.
