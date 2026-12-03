# PANDUAN DAN ALUR KERJA SURAT TUGAS SIPADI

**Aplikasi**: SIPADI (Sistem Informasi Pengarsipan Digital) — PT Sang Hyang Seri  
**Tanggal Rilis**: 11 November 2026  
**Status Basis Data**: **ZERO DATABASE SCHEMA MUTATION** (Tanpa migrasi, tanpa `ALTER TABLE`, 100% menggunakan skema tabel eksisting)  
**Tabel Terkait**: `tb_surat_tugas`, `tb_surat_tugas_personil`, `tb_surat_tugas_pemeriksa`, `tb_surat_masuk`, `tb_document_inbox`

---

## 1. Ringkasan Eksekutif

Dokumen ini mendefinisikan arsitektur tata kelola naskah dinas **Surat Tugas** di lingkungan SIPADI, mencakup alur pembuatan, persetujuan bertingkat, penandatanganan/finalisasi, distribusi terpadu ke **Surat Masuk**, penataan lembar cetak PDF resmi, serta sinkronisasi notifikasi lonceng dan sidebar.

### Prinsip Utama:
1. **Pintu Masuk Terpadu (*Unified Inbox*)**: Seluruh dokumen Surat Tugas yang telah resmi disahkan (status `selesai`) otomatis didistribusikan ke menu **`Surat` ➔ `Surat Masuk`** bagi setiap personil yang ditugaskan dengan tanda badge khusus **`Surat Tugas`**.
2. **Notifikasi Bersih & Sinkron**: Dokumen yang telah selesai tidak lagi menjadi tugas tertunda di Kotak Proses Pembuat/Pemeriksa/Penandatangan (badge lonceng dan sidebar langsung bersih/0). Bagi penerima tugas, notifikasi baru muncul di Surat Masuk dan otomatis hilang begitu dokumen dibuka dan dibaca (*read*).
3. **Standar SSOT Kolom Aksi 32px**: Seluruh tombol aksi pada tabel index tahapan (`Draft`, `Persetujuan`, `Finalisasi`) menggunakan format *Icon-Only Square* berukuran presisi 32px × 32px dengan tooltip deskriptif, sehingga tabel rapi dan tidak ada teks kata yang meluber/terpotong.
4. **Format Cetak PDF Baku & Formal**: Tabel kaku redundan `DETAIL PENUGASAN` ditiadakan dari lembar cetak PDF Surat Tugas, sehingga dokumen mengalir luwes dan formal dari teks isi surat langsung ke tanggal, tanda tangan resmi, dan QR Code verifikasi.

---

## 2. Diagram Alur Kerja (Workflow Flowchart)

```mermaid
flowchart TD
    subgraph KONSEPTOR["1. Tahap Konseptor / Pembuat"]
        A["Buat Surat Tugas Baru"] --> B["Status: DRAFT"]
        B --> C["Input Metadata, Lokasi, Isi Surat, dan Personil"]
        C --> D["Kirim ke Pemeriksa"]
    end

    subgraph PEMERIKSAAN["2. Tahap Pemeriksaan"]
        D --> E["Status: MENUNGGU_PERSETUJUAN"]
        E --> F{"Pemeriksa Meninjau Draf"}
        F -- "Revisi (Kembalikan)" --> G["Status: REVISI (Kembali ke Konseptor)"]
        G --> C
        F -- "Batalkan" --> H["Status: BATAL (Diberi Watermark DIBATALKAN)"]
        F -- "Setuju" --> I["Lanjut ke Pemeriksa Berikutnya / Penandatangan"]
    end

    subgraph FINALISASI["3. Tahap Finalisasi / Penandatangan"]
        I --> J["Status: MENUNGGU_TTD"]
        J --> K{"Penandatangan Meninjau"}
        K -- "Revisi" --> G
        K -- "Batalkan" --> H
        K -- "Setuju & Sahkan" --> L["Status: SELESAI (Nomor Surat Terbit)"]
    end

    subgraph DISTRIBUSI["4. Distribusi Otomatis ke Penerima Tugas"]
        L --> M["Sistem Eksekusi distributeToSuratMasuk()"]
        M --> N["Buat Record tb_surat_masuk (asal = 'surat_tugas')"]
        M --> O["Buat Record tb_document_inbox (status = 'unread')"]
        
        N & O --> P["Personil yang Ditugaskan Buka Menu 'Surat Masuk'"]
        P --> Q["Badge Ungu: 'Surat Tugas' & Notifikasi Lonceng Aktif"]
        Q --> R["Personil Buka Naskah (Read)"]
        R --> S["Status Baca: READ & Badge Notifikasi Otomatis Hilang"]
    end

    subgraph ARSIP["5. Pemantauan Dokumen Selesai"]
        L --> T["Konseptor & Penandatangan Memantau di:"]
        T --> U["Kotak Proses > Surat Tugas > Status"]
        U --> V["Tindakan Bawah: 'Status Dokumen: Telah Selesai - Terdistribusi'"]
        U --> W["Badge Lonceng Kotak Proses: 0 (Bersih Tanpa Notifikasi Palsu)"]
    end
```

---

## 3. Rincian Teknis Implementasi

### A. Distribusi ke Surat Masuk (`SuratTugasController::distributeToSuratMasuk`)
Setiap kali naskah Surat Tugas disetujui oleh Penandatangan (`approvePenandatangan`), sistem menjalankan distribusi atomik di dalam database transaction:
1. Melakukan iterasi seluruh baris di `tb_surat_tugas_personil`.
2. Menyelesaikan assignment aktif (*fallback cascade*) bagi personil yang tercatat.
3. Membuat record di `tb_surat_masuk`:
   * `surat_tugas_id`: Terhubung ke naskah asal.
   * `asal`: `SuratMasuk::ASAL_SURAT_TUGAS` (`'surat_tugas'`).
   * `tujuan_id`: ID Karyawan personil.
   * `tujuan_assignment_id`: ID Assignment personil saat penugasan.
   * `pengirim`: Label penandatangan naskah surat tugas.
4. Membuat record di `tb_document_inbox` dengan `status = DocumentInbox::STATUS_UNREAD`.

### B. Sinkronisasi Notifikasi Lonceng & Sidebar
* **Masalah Lama**: Variabel `surat_tugas_status` di [`NotificationService.php`](file:///e:/Local/SIPADI/app/Services/NotificationService.php) menghitung seluruh Surat Tugas berstatus selesai tanpa batas waktu, sehingga naskah yang sudah selesai memicu notifikasi permanen di dropdown lonceng tetapi tidak dijumlahkan pada badge angka merah di atas.
* **Perbaikan SSOT**:
  * `$suratTugasStatusCount` dinolkan karena dokumen selesai adalah arsip pemantauan (*pure history*), bukan pekerjaan tertunda.
  * Dropdown item `Status Surat Tugas` pada [`navbar.blade.php`](file:///e:/Local/SIPADI/resources/views/partials/navbar.blade.php) ditiadakan.
  * Angka pada badge lonceng navbar dan menu sidebar kini 100% klop dan konsisten.

### C. Penataan dan Penyeragaman Tabel Indeks Surat Tugas (Standar SSOT Surat Keluar)
Pada [`draft.blade.php`](file:///e:/Local/SIPADI/resources/views/kotakproses/surattugas/draft.blade.php), [`persetujuan.blade.php`](file:///e:/Local/SIPADI/resources/views/kotakproses/surattugas/persetujuan.blade.php), [`finalisasi.blade.php`](file:///e:/Local/SIPADI/resources/views/kotakproses/surattugas/finalisasi.blade.php), dan [`status.blade.php`](file:///e:/Local/SIPADI/resources/views/kotakproses/surattugas/status.blade.php):
* **Struktur Kolom Seragam**: `Tanggal` (pertama), `Nomor Surat`, `Perihal`, `Kepada`, `Status`, dan `Aksi`.
* **Format Kolom "Kepada"**:
  * Jika hanya 1 penerima tugas: ditampilkan normal tanpa nomor urut.
  * Jika 2 atau lebih: ditampilkan dengan nomor urut (`1. [Jabatan] ([Nama])`, `2. ...`).
  * Jika lebih dari 3 personil: hanya menampilkan 3 orang teratas, diikuti teks/badge statis non-klik `+ lihat detail`.
* **Meniadakan Kolom `No`**: Mengikuti standar modern Surat Keluar di mana kolom penomoran statis dihilangkan dan pengurutan berbasis kronologis tanggal (`order: [[0, 'desc']]`).
* **Header `thead-light` & Fixed Column Widths**: Menggunakan styling CSS terisolasi (`card` & `card-body overflow: hidden`, fixed min-width 1056px, lebar kolom proporsional) sehingga tabel tidak meluber horizontal secara canggung di layar monitor standar.
* **Tombol Aksi Tunggal Bersih**: Menggunakan tombol Detail tunggal (`btn btn-info btn-sm` dengan ikon dokumen/mata), di mana seluruh aksi lanjutan (Setujui, Revisi, Finalisasi/TTD, Batal) dijalankan secara komprehensif di halaman `show.blade.php`.

### D. Penataan Lembar Cetak PDF Resmi ([`cetak_surat.blade.php`](file:///e:/Local/SIPADI/resources/views/kotakproses/suratkeluar/pdf/cetak_surat.blade.php))
* Tabel redundan `DETAIL PENUGASAN` ditiadakan dari cetak PDF.
* Penugasan personil, tanggal, dan lokasi tugas yang telah tertulis dalam narasi surat mengalir alami langsung ke bagian tanda tangan, stempel, dan QR Code verifikasi dokumen resmi.

### E. Penataan Halaman Detail Dokumen ([`show.blade.php`](file:///e:/Local/SIPADI/resources/views/kotakproses/surattugas/show.blade.php))
* Card bawah naskah berstatus selesai diperbarui:
  * **Judul**: `Status Dokumen: Telah Selesai`
  * **Keterangan**: `Surat tugas telah selesai diproses dan sudah terdistribusi ke penerima.`
  * **Badge**: `<span class="badge badge-success px-3 py-2"><i class="fas fa-check-double mr-1"></i>Terdistribusi</span>`
* Tabel personil yang ditugaskan menampilkan jabatan sekaligus nama lengkap karyawan penerima tugas.

