# PANDUAN ARSITEKTUR DAN ALUR MULTI-JABATAN (MULTI-ASSIGNMENT) SIPADI
## PT Sang Hyang Seri

---

## 1. Pendahuluan dan Konsep Dasar

Dalam struktur tata kelola persuratan dinas di **PT Sang Hyang Seri**, seorang pegawai dapat memegang lebih dari satu penugasan jabatan secara bersamaan dalam periode waktu tertentu. Penugasan ini dikelola melalui sistem **Multi-Assignment Jabatan** (`tb_jabatan_assignment`).

### 1.1 Tipe Penugasan Jabatan
1. **Definitif**: Jabatan struktural utama pegawai tetap.
2. **Plh (Pelaksana Harian)**: Penugasan sementara untuk menjalankan tugas rutin saat pejabat definitif berhalangan sementara.
3. **Plt (Pelaksana Tugas)**: Penugasan sementara untuk mengisi kekosongan jabatan definitif sampai pejabat definitif ditetapkan.

### 1.2 Contoh Kasus Riil
Pegawai **Adhi Cahyono Nugroho** (`id_karyawan: 2`):
- **Assignment 2**: *Direktur Utama* (Status: Aktif, Tipe: Definitif)
- **Assignment 929**: *Plh. Direktur Operasi & Komersial* (Status: Aktif, Tipe: PLH)

Kedua assignment ini aktif dan memiliki wewenang administratif masing-masing, baik sebagai **Penerima Utama (Kepada)**, **Pemeriksa (Reviewer)**, **Penandatangan (Signer)**, maupun **Penerima Salinan (Tembusan)**.

---

## 2. Arsitektur Dual-Storage: Enterprise Foundation vs Legacy Storage

Sistem persuratan SIPADI menerapkan arsitektur transisi yang menggabungkan dua lapisan penyimpanan data:

```mermaid
flowchart TD
    FormInput["Form Input Pengguna\n(Rekam / Kotakproses)"] --> Controller["Controller\n(Rekam & Kotakproses)"]
    
    Controller --> Deduplikasi{"Deduplikasi Aplikasi\n(Berdasarkan karyawan_id)"}
    
    Deduplikasi -->|"Simpan Baris Pertama\n+ Simpan assignment_id"| LegacyTables[("Tabel Relasi Legacy\n- tb_tembusan_memo\n- tb_tembusan_suratkeluar\n- tb_penerima_surat_keluar\nConstraint: UNIQUE(doc_id, karyawan_id)")]
    
    Controller -->|"Simpan Semua Assignment\n(Sequence 1..N)"| EnterpriseFoundation[("Tabel Enterprise Foundation\n- tb_document_recipients\n- tb_document_actors\nConstraint: UNIQUE(doc, role, seq)")]

    LegacyTables --> FallbackViews["Tampilan View & Query Legacy"]
    EnterpriseFoundation --> CanonicalViews["Tampilan Naskah Resmi,\nCetak PDF & Tracking Akurat"]
```

### 2.1 Mengapa Dibutuhkan Deduplikasi di Level Aplikasi?
- **Batasan Database**: Tabel-tabel relasi legacy (`tb_tembusan_memo`, `tb_tembusan_suratkeluar`, `tb_penerima_surat_keluar`) memiliki indeks unik bawaan berbasis `(document_id, id_karyawan)`.
- **Kebijakan Operasional**: Database produksi **tidak boleh diubah strukturnya** (*zero schema modification*).
- **Solusi**: 
  - Pada layer Enterprise Foundation (`tb_document_recipients`), seluruh penugasan jabatan yang dipilih disimpan utuh dengan nomor urutan masing-masing (`sequence 1`, `sequence 2`, dst.).
  - Pada layer relasi legacy, sistem melakukan deduplikasi otomatis di memori aplikasi sebelum melakukan `insert`/`create`, sehingga tidak pernah memicu error `SQLSTATE[23000]: 1062 Duplicate entry`. Kolom `assignment_id` juga disimpan agar relasi historis tetap terhubung dengan benar.

---

## 3. Alur Logika Pemilihan Multi-Jabatan pada Rekam Dokumen

### 3.1 Alur Rekam Memorandum & Rekam Surat Keluar

```mermaid
flowchart TD
    Start([Mulai: Pengguna Memilih Pegawai Multi-Jabatan]) --> InputSelect["User memilih opsi dropdown:\n1. Adhi Cahyono Nugroho - Direktur Utama (ID 2)\n2. Adhi Cahyono Nugroho - Plh. Direktur Operasi & Komersial (ID 929)"]
    
    InputSelect --> FormSubmit["Kirim Form Request ke Controller\n(tembusan_ids[] / tembusan_assignment_ids[])"]
    
    FormSubmit --> ResolveActive["Ambil data objek JabatanAssignment aktif\nactiveAssignmentsInInputOrder()"]
    
    ResolveActive --> SplitFlow{"Cabangkan Penyimpanan"}
    
    subgraph Enterprise_Foundation ["1. Enterprise Foundation (Canonical SSOT)"]
        SplitFlow --> LoopEF["Iterasi setiap Assignment ID\n(Seq 1, Seq 2, ...)"]
        LoopEF --> InsertEF["Simpan ke tb_document_recipients:\n- doc_type & doc_id\n- recipient_group: tembusan\n- assignment_id (2 & 929)\n- display_label snapshot"]
    end
    
    subgraph Legacy_Sync ["2. Sinkronisasi Relasi Legacy"]
        SplitFlow --> LoopLegacy["Iterasi Assignment terurut input"]
        LoopLegacy --> CheckDup{"Apakah id_karyawan\nsudah diproses di batch ini?"}
        CheckDup -- "Ya (Duplikat Pegawai)" --> SkipLegacy["Skip simpan ke tabel legacy\n(Cegah SQL 1062)"]
        CheckDup -- "Tidak (Baris Pertama)" --> SaveLegacy["Simpan ke tabel legacy:\n- id_karyawan\n- assignment_id (Tercatat!)\n- display_label snapshot"]
    end
    
    InsertEF --> FinishTrans["Commit Database Transaction"]
    SaveLegacy --> FinishTrans
    SkipLegacy --> FinishTrans
    
    FinishTrans --> End([Selesai: Dokumen Tersimpan Bersih])
```

---

## 4. Alur Pemeriksa Chain & Penandatangan Multi-Jabatan

Dalam proses persetujuan naskah dinas di PT Sang Hyang Seri, alur peninjauan (*reviewer chain*) dan penandatanganan (*signing*) juga mendukung penugasan multi-jabatan.

```mermaid
flowchart TD
    StartReview([Penyusunan Rantai Pemeriksa / TTD]) --> PickReviewer["Pembuat memilih pemeriksa:\nContoh: Plh. Direktur Operasi & Komersial (Assignment 929)"]
    
    PickReviewer --> ReviewerService["MemoPemeriksaChainService /\nSuratKeluarPemeriksa Sync"]
    
    ReviewerService --> CreateActors["Simpan ke tb_document_actors:\n- actor_role: reviewer / signer\n- assignment_id: 929\n- urutan: 1..N"]
    
    ReviewerService --> CreateApproval["Simpan ke tb_memo_approval / tb_surat_keluar_pemeriksa:\n- karyawan_id: 2\n- assignment_id: 929\n- urutan: 1..N\n- status: pending / menunggu_giliran"]
    
    CreateApproval --> InboxNotif["Notifikasi & Dashboard Kotakproses:\nSistem memvalidasi assignment_id aktif user login"]
    
    InboxNotif --> AccessCheck{"User sedang aktif dengan\nAssignment 929?"}
    AccessCheck -- "Ya" --> CanAction["Bisa Setujui / Tanda Tangan / Disposisi\nsesuai wewenang Plh"]
    AccessCheck -- "Tidak (Sedang aktif sebagai Dirut)" --> SwitchScope["Sistem otomatis mendeteksi kepemilikan assignment\natau meminta beralih peran"]
    
    CanAction --> NextStep([Lanjut ke Urutan Berikutnya / Selesai])
    SwitchScope --> CanAction
```

---

## 5. Alur Cetak PDF & Tampilan Naskah Dinas Resmi

Ketika naskah dinas resmi dicetak atau di-preview ke format PDF, label jabatan yang tertera pada bagian **Kepada**, **Pemeriksa**, **Penandatangan**, maupun **Tembusan** harus mencerminkan nomenklatur penugasan yang sebenarnya (bukan hanya jabatan definitif pegawai).

```mermaid
flowchart TD
    PDFStart([Mulai: Render Naskah PDF]) --> FetchRecipients["Ambil data Tembusan / Penerima:\nSuratKeluar::find($id) atau Memo::find($id)"]
    
    FetchRecipients --> CheckSource{"Apakah data Canonical\n(tb_document_recipients) tersedia?"}
    
    CheckSource -- "Tersedia (Prioritas Utama)" --> RenderCanonical["Render setiap item sesuai sequence:\n1. Adhi Cahyono Nugroho - Direktur Utama\n2. Adhi Cahyono Nugroho - Plh. Direktur Operasi & Komersial"]
    
    CheckSource -- "Kosong (Fallback Legacy)" --> ResolveLegacy["Baca tb_tembusan_suratkeluar / tb_tembusan_memo"]
    ResolveLegacy --> CheckAsgCol{"Apakah assignment_id\nterisi pada baris legacy?"}
    
    CheckAsgCol -- "Terisi (Hasil Fix)" --> ResolveByAsg["TimeAwareAssignmentResolver::resolveDisplayLabel()\nmenggunakan relasi assignment terkait\n-> Tampil: 'Plh. Direktur Operasi & Komersial'"]
    
    CheckAsgCol -- "Kosong / NULL (Data Lama)" --> FallbackDefinitif["Fallback ke activeAssignment definitif karyawan"]
    
    RenderCanonical --> OutputPDF["Generate PDF Selesai\n(Stempel QR Code & Tembusan Lengkap)"]
    ResolveByAsg --> OutputPDF
    FallbackDefinitif --> OutputPDF
```

---

## 6. Alur Ubah Tembusan di Kotakproses

Pengguna dapat mengubah daftar tembusan pada tahap draft melalui modal interaktif:

```mermaid
flowchart TD
    OpenModal["Klik Tombol 'Ubah Tembusan' di Kotakproses"] --> LoadCandidates["Load Modal Blade:\n- Ambil kandidat assignment aktif\n- Match selected assignment IDs dari canonical / legacy fallback"]
    
    LoadCandidates --> UserEdit["Pengguna menambah/menghapus assignment:\nMisal memilih 2 penugasan dari pejabat yang sama"]
    
    UserEdit --> SubmitModal["POST /kotakproses/.../tembusan\n(tembusan_ids[] / tembusan_assignment_ids[])"]
    
    SubmitModal --> DeleteOld["Hapus relasi lama:\n- Delete tb_tembusan_... untuk dokumen ini\n- Delete tb_document_recipients (group tembusan)"]
    
    DeleteOld --> ReInsertEF["Insert ulang ke tb_document_recipients\n(Semua assignment disimpan per sequence)"]
    
    DeleteOld --> ReInsertLegacy["Insert ke tabel legacy dengan pelindung deduplikasi:\n- Hanya 1 baris per id_karyawan yang di-insert\n- assignment_id tetap diikutsertakan"]
    
    ReInsertEF --> SyncDone["Flash Success: 'Tembusan berhasil diperbarui'"]
    ReInsertLegacy --> SyncDone
```

---

## 7. Matriks Data Model & Proteksi Kolom

| Nama Tabel | Peran Arsitektur | Kunci Unik di Database | Kolom `assignment_id` | Strategi Multi-Assignment |
| :--- | :--- | :--- | :---: | :--- |
| `tb_document_recipients` | **Canonical SSOT** | `(doc_type, doc_id, group, role, seq)` | **Ada** | Mendukung multi-assignment penuh tanpa batas. |
| `tb_document_actors` | **Canonical Actors** | `(doc_type, doc_id, role, seq)` | **Ada** | Mendukung multi-assignment penuh untuk rantai reviewer/signer. |
| `tb_tembusan_memo` | Relasi Legacy Memo | `(id_memo, id_karyawan)` | **Ada** | Deduplikasi `id_karyawan` di aplikasi + simpan `assignment_id`. |
| `tb_tembusan_suratkeluar` | Relasi Legacy SK | `(id_surat_keluar, id_karyawan)` | **Ada** | Deduplikasi `id_karyawan` di aplikasi + simpan `assignment_id`. |
| `tb_penerima_surat_keluar` | Relasi Legacy Penerima SK | `(surat_keluar_id, id_karyawan, jenis)` | **Ada** | Deduplikasi `id_karyawan` internal di aplikasi + simpan snapshot. |
| `tb_memo_penerima` | Relasi Legacy Kepada Memo | *(Tidak ada unique constraint)* | **Ada** | Simpan setiap assignment dengan `assignment_id` dan `urutan`. |
| `tb_memo_approval` | Relasi Legacy Reviewer Memo | `(memo_id, urutan)` | **Ada** | Meneruskan `assignment_id` dari rantai pemeriksa. |
| `tb_tembusan_suratmasuk` | Distribusi Surat Masuk | `(id_surat_masuk, assignment_id)` | **Ada** | Mendukung multi-assignment langsung di database. |

---

## 8. Ringkasan Implementasi Kode Program

Perbaikan multi-assignment ini diintegrasikan pada berkas-berkas berikut:
1. `app/Http/Controllers/Rekam/RekamMemorandumController.php`: Deduplikasi `karyawan_id` & pengisian `assignment_id` pada `tb_tembusan_memo` dan `tb_memo_penerima`.
2. `app/Http/Controllers/Rekam/RekamSuratKeluarController.php`: Deduplikasi `id_karyawan` & pengisian rich metadata snapshot + `assignment_id` pada `tb_tembusan_suratkeluar` dan `tb_penerima_surat_keluar`.
3. `app/Http/Controllers/Kotakproses/MemorandumController.php`: Deduplikasi `karyawan_id` & pengisian `assignment_id` pada `updateTembusan()` dan `updateKepada()`.
4. `app/Http/Controllers/Kotakproses/SuratKeluarController.php`: Deduplikasi `id_karyawan` pada `syncTembusan()` dan `syncPenerimaRows()`, serta eager loading relasi assignment saat cetak/preview.
5. `app/Services/Memorandum/MemoPemeriksaChainService.php`: Pengisian `assignment_id` pada entri `MemoApproval`.
6. `app/Services/SuratKeluarFinalQrService.php`: Eager load relasi assignment tembusan pada proses stempel QR Dokumen Final.
7. `resources/views/kotakproses/memorandum/modals/modal-tembusan.blade.php`: Resolusi fallback assignment ID untuk legacy records.
8. `resources/views/kotakproses/suratkeluar/modals/modal-tembusan.blade.php`: Resolusi fallback assignment ID untuk legacy records.
