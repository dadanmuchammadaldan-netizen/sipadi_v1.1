# Laporan Audit Komprehensif: Dampak Mutasi Jabatan terhadap Visibilitas Dokumen di SIPADI

**Tanggal Audit:** 06 November 2026  
**Metode Audit:** Analisis statis kode controller (*code review*) dan audit query analitis (*read-only*) pada database SIPADI.  
**Integritas Data:** **100% Read-Only.** Tidak ada penambahan, pengubahan, atau penghapusan data apa pun pada database `sipadi`.

---

## 1. Ringkasan Eksekutif (Executive Summary)

Kekhawatiran Anda **terbukti sangat tepat dan valid**. 

Dari hasil audit menyeluruh pada seluruh modul sistem SIPADI, ditemukan bahwa ketika seorang pegawai mengalami **mutasi, rotasi, atau promosi jabatan**, penugasan lama di `tb_jabatan_assignment` diubah statusnya menjadi `tidak_aktif` (atau dibuatkan ID assignment baru).

Dampaknya, dokumen-dokumen yang diproses, diperiksa, ditandatangani, atau diterima pada masa penugasan lama **hilang dari daftar (index list)** saat user tersebut login dengan penugasan barunya. Bahkan, dokumen yang sedang dalam proses berjalan (*in-flight approval*) berpotensi **terjebak (stuck)** karena penugasan lama tidak lagi diakui oleh filter controller.

### Temuan Kunci:
1. **Total Pegawai Terdampak Mutasi:** Ada **39 orang pegawai** di SIPADI yang memiliki riwayat mutasi (memiliki penugasan aktif dan penugasan historis tidak aktif).
2. **Total Record Historis yang Terkunci di Assignment Lama:**
   - **Memorandum Masuk (`tb_memo_penerima`):** **1.026 dokumen**
   - **Tembusan Memorandum (`tb_tembusan_memo`):** **544 dokumen**
   - **Persetujuan/Finalisasi Memorandum (`tb_memo_approval`):** **215 dokumen**
   - **Disposisi Surat Masuk (`tb_disposisi_suratmasuk_detail`):** **152 dokumen**
   - **Inbox Surat Masuk (`tb_document_inbox`):** **99 dokumen**
   - **Pemeriksa Surat Keluar (`tb_surat_keluar_pemeriksa`):** **31 dokumen**
   - **Surat Masuk (`tb_surat_masuk.tujuan_assignment_id`):** **35 dokumen**
   - **Pemeriksa Surat Tugas (`tb_surat_tugas_pemeriksa`):** **5 dokumen**
3. **Dokumen Sedang Berjalan (*Pending/In-Flight*) yang Terjebak:**
   - **1 Memorandum** (Memo ID `1364` - status pending pemeriksaan)
   - **3 Surat Tugas** (ST ID `2`, `16`, `25` - status menunggu persetujuan)

---

## 2. Akar Masalah Teknis (*Root Cause Analysis*)

Masalah ini bersumber dari benturan arsitektur antara **Model Pegawai Personal (`id_karyawan`)** dengan **Model Penugasan Tunggal (*Strict Single Active Assignment First*)**:

```mermaid
flowchart TD
    A["Pegawai Mengalami Mutasi Jabatan"] --> B["Assignment Lama: status = 'tidak_aktif'<br/>Assignment Baru: status = 'aktif' (current_assignment_id)"]
    B --> C["User Login dengan Assignment Baru"]
    C --> D["Controller Query Filter Dokumen:"]
    D --> E["HANYA memfilter: where assignment_id = current_assignment_id<br/>atau whereIn('assignment_id', activeAssignmentIds)"]
    E --> F["DOKUMEN HILANG DARI INDEX LIST!"]
    F --> G["Dokumen pada masa jabatan lama tidak tampil di akun user yang mutasi"]
    F --> H["Dokumen juga TIDAK tampil di pejabat pengganti (karena beda ID assignment/karyawan)"]
```

### Penyebab Spesifik per Modul:

### A. Modul Memorandum (Persetujuan & Finalisasi di Kotak Proses)
* **File:** `app/Http/Controllers/Kotakproses/Memorandum/MemoApprovalController.php`
* **Lokasi Kode:** Baris 48–50, 70–75 (Pemeriksa) dan Baris 397–417 (Penandatangan)
* **Penyebab:**
  ```php
  $allowedAssignmentIds = array_values(array_filter([(int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0)]));
  ...
  $query->whereHas('memo.documentActors', function ($actorQuery) use ($allowedAssignmentIds): void {
      $actorQuery->whereIn('assignment_id', $allowedAssignmentIds);
  });
  ```
  Query hanya memasukkan **1 ID penugasan aktif saat ini**. Jika memo diajukan saat user memegang jabatan lama (assignment lama), memo tersebut **tidak akan pernah muncul** di daftar persetujuan atau finalisasi user tersebut.

### B. Modul Memorandum Masuk & Tembusan
* **File:** `app/Http/Controllers/Memorandum/MemorandumController.php`
* **Lokasi Kode:** Baris 130–133 (`masukDataTablesJson`) dan Baris 861–868 (`tembusanDataTablesJson`)
* **Penyebab:**
  Di `masukDataTablesJson`, query hanya mengecek:
  ```php
  $baseQuery->whereHas('penerima', function ($p) use ($allowedRecipientIds) {
      $p->whereIn('karyawan_id', $allowedRecipientIds)->where('tipe', 'kepada');
  });
  ```
  Jika memo masuk dikirimkan berdasarkan jabatan/assignment, tetapi pejabatnya telah berganti, maka **pejabat pengganti yang baru tidak dapat melihat riwayat memo masuk jabatan tersebut** karena record di database masih mencatat `karyawan_id` pejabat lama.

### C. Modul Disposisi Masuk Surat
* **File:** `app/Http/Controllers/Surat/DisposisiController.php`
* **Lokasi Kode:** Baris 71, 2310–2318 (`activeAssignmentIds`)
* **Penyebab:**
  ```php
  $ids = JabatanAssignment::query()
      ->where('karyawan_id', $user->id_karyawan)
      ->where('status', JabatanAssignment::STATUS_AKTIF)
      ->pluck('id');
  ```
  Query secara ketat menyaring `status = 'aktif'`. Jika disposisi diterima saat masih di penugasan lama (`kepada_assignment_id` lama), disposisi tersebut berpotensi tidak terbaca oleh controller.

### D. Modul Kotak Proses Surat Tugas (Status & Persetujuan)
* **File:** `app/Http/Controllers/Kotakproses/SuratTugasController.php`
* **Lokasi Kode:** Baris 80–97 (`persetujuan`), 107–118 (`finalisasi`), dan 148–183 (`status`)
* **Penyebab:**
  Variable `$allowedAssignmentIds` hanya diisi dari `$this->currentAssignmentId()`. Semua Surat Tugas yang diperiksa atau ditugaskan pada assignment historis tereliminasi dari filter.

---

## 3. Rincian Data Pegawai & Modul yang Terdampak

Berdasarkan audit data aktual pada database lokal, berikut adalah rincian pegawai yang mengalami dokumen hilang akibat mutasi:

### 1. Sdr. Yogi Hendaya, SE. MM. (User ID: 43)
| Modul | Jumlah Dokumen di Assignment Aktif | Total Dokumen (Aktif + Historis) | **Jumlah Dokumen Hilang** |
| :--- | :---: | :---: | :---: |
| **Memorandum Masuk** | 169 | 1.045 | **876 dokumen** |
| **Disposisi Surat Masuk** | 0 | 117 | **117 dokumen** |
| **Memorandum Finalisasi (TTD)** | 14 | 85 | **71 dokumen** |
| **Memorandum Persetujuan** | 2 | 18 | **16 dokumen** |
| **Surat Masuk** | 2 | 16 | **14 dokumen** |

### 2. Sdri. Fani Dwi Sepnita, S.Psi, S.Pd (User ID: 61)
*(Mutasi dari AVP HR Strategy & Development ke VP HR & General Affair)*
| Modul | Jumlah Dokumen di Assignment Aktif | Total Dokumen (Aktif + Historis) | **Jumlah Dokumen Hilang** |
| :--- | :---: | :---: | :---: |
| **Memorandum Masuk** | 277 | 373 | **96 dokumen** |
| **Memorandum Finalisasi (TTD)** | 322 | 413 | **91 dokumen** |
| **Surat Masuk** | 8 | 12 | **4 dokumen** |
| **Memorandum Persetujuan** | 68 | 72 | **4 dokumen** |
| **Surat Keluar Persetujuan** | 17 | 19 | **2 dokumen** |
| **Surat Tugas Persetujuan** | 0 | 1 | **1 dokumen** |

### 3. Sdri. Nur Aini, SH (User ID: 32)
*(Mutasi dari Corporate Secretary ke VP Governance, Risk & Compliance)*
| Modul | Jumlah Dokumen di Assignment Aktif | Total Dokumen (Aktif + Historis) | **Jumlah Dokumen Hilang** |
| :--- | :---: | :---: | :---: |
| **Surat Keluar Persetujuan** | 3 | 31 | **28 dokumen** |
| **Surat Masuk** | 16 | 30 | **14 dokumen** |
| **Surat Tugas Persetujuan** | 0 | 1 | **1 dokumen** |

### 4. Sdr. Agus Suharjono S.E Msi. (User ID: 60)
*(Mutasi dari VP HR & General Affair ke Corporate Secretary)*
| Modul | Jumlah Dokumen di Assignment Aktif | Total Dokumen (Aktif + Historis) | **Jumlah Dokumen Hilang** |
| :--- | :---: | :---: | :---: |
| **Surat Masuk** | 53 | 90 | **37 dokumen** |
| **Surat Tugas Persetujuan** | 0 | 3 | **3 dokumen** |

### 5. Sdr. Yuris Satria Herlambang, SH (User ID: 34)
*(Mutasi internal legal / corporate secretary)*
| Modul | Jumlah Dokumen di Assignment Aktif | Total Dokumen (Aktif + Historis) | **Jumlah Dokumen Hilang** |
| :--- | :---: | :---: | :---: |
| **Memorandum Finalisasi (TTD)** | 60 | 85 | **25 dokumen** |
| **Memorandum Persetujuan** | 333 | 335 | **2 dokumen** |

---

## 4. Dokumen Sedang Berjalan (*Pending/In-Flight*) yang Terjebak

Audit menemukan **4 dokumen aktif yang saat ini tertahan** di sistem karena penerima/pemeriksa yang ditugaskan telah berpindah jabatan:

1. **Memorandum ID `1364`**:
   - Status Memo: Menunggu Persetujuan
   - Role Pemeriksa: `pemeriksa` (Status: `pending`)
   - Assignment Tercatat: ID `853` (Status penugasan: `tidak_aktif`)
   - Pegawai: Yuris Satria Herlambang, SH
   - **Akibat:** Tidak muncul di daftar persetujuan Yuris karena penugasan aktifnya sekarang ID `19`. Memo tidak bisa disetujui tanpa intervensi.

2. **Surat Tugas ID `2`, `16`, dan `25`**:
   - Status: Menunggu Persetujuan
   - Assignment Pemeriksa: ID `17` (Nur Aini) dan ID `33` (Agus Suharjono)
   - Status Penugasan Pemeriksa: `tidak_aktif`
   - **Akibat:** Tidak muncul di menu Persetujuan Surat Tugas siapapun.

---

## 5. Pilihan Solusi Kebijakan (*Design Decision Options*)

Untuk menyelesaikan masalah ini secara bersih **tanpa mengubah database**, ada 2 pendekatan kebijakan yang perlu disepakati:

### Opsi A: Pendekatan Riwayat Portofolio Pegawai (*Employee Portfolio Scope*) - **Sangat Direkomendasikan**
* **Konsep:** Seluruh dokumen yang pernah dibuat, diperiksa, ditandatangani, atau diterima oleh pegawai bersangkutan di masa lalu **tetap menjadi hak akses pegawai tersebut**, di manapun jabatan barunya saat ini.
* **Implementasi Kode:**
  - Pada query controller, pencarian assignment pegawai diperluas dari hanya penugasan aktif menjadi **seluruh penugasan milik `karyawan_id` yang bersangkutan** (`where('karyawan_id', $user->id_karyawan)` baik aktif maupun historis).
  - Khusus dokumen yang berstatus *Selesai / Arsip / Disposisi*, user dapat melihat seluruh riwayat kerjanya secara utuh.
* **Keunggulan:**
  - 100% aman, dokumen lama langsung muncul kembali saat user login.
  - User tidak merasa "kehilangan file/pekerjaan lamanya".

### Opsi B: Pendekatan Berbasis Jabatan (*Position Succession Scope*)
* **Konsep:** Dokumen kedinasan (terutama Surat Masuk, Memo Masuk, dan Disposisi Masuk) melekat pada **Kursi Jabatan**, bukan pada orangnya.
  - Pejabat lama yang pindah ke divisi lain tidak lagi melihat surat divisi lamanya.
  - Pejabat baru (pengganti) otomatis mewarisi seluruh arsip surat masuk divisi tersebut.
* **Tantangan:** Jika memilih Opsi B, sistem harus memiliki mapping serah-terima jabatan otomatis di level query agar pejabat baru bisa membaca surat yang ditujukan ke assignment pendahulunya.

---

## 6. Status & Langkah Selanjutnya

1. **Kode & Database Belum Diubah:** Sesuai instruksi Anda, laporan ini murni audit investigasi dan pelaporan (*zero changes made*).
2. **Dokumen Tersimpan:** Laporan ini telah didokumentasikan secara permanen di direktori proyek:
   `docs/LAPORAN_AUDIT_DAMPAK_MUTASI_DOKUMEN_SIPADI.md`
3. **Menunggu Arahan Anda:** Silakan pelajari temuan ini, dan beri tahu kami apakah Anda setuju menerapkan **Opsi A** (memunculkan kembali seluruh dokumen historis penugasan pegawai) agar dapat kami jadwalkan implementasinya secara bertahap dan rapi.

