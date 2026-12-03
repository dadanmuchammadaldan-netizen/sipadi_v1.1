# BUKU PANDUAN DAN DOKUMENTASI LENGKAP ALUR SISTEM SIPADI
### PT SANG HYANG SERI
*(Sistem Informasi Pengarsipan Digital)*

---

## DAFTAR ISI

| Struktur Dokumen | Bab / Sub-Bab Judul | Diagram Arsitektur | Halaman |
| :--- | :--- | :--- | :---: |
| **BAB 1** | **PETA GLOBAL SISTEM, MULTI-ASSIGNMENT & TATA KELOLA AKTOR** | | **3** |
| | 1.1 Gambaran Umum & Siklus Dokumen SIPADI | | 3 |
| | 1.2 Konsep Multi-Assignment (Definitif, Plh, Plt) | | 3 |
| | 1.3 Matriks Aktor Sistem & Wewenang | | 3 |
| | 1.4 Flowchart Alur Global SIPADI | Diagram 1 | 4 |
| | 1.5 Alur Aktivitas & Peran Aktor SIPADI (User, Sekretaris, PIC, Admin) | Diagram 2 | 5 |
| | 1.6 Tata Kelola Pembuatan & Penambahan Assignment Jabatan (Dual-Entry) | Diagram 3 | 6 |
| **BAB 2** | **ARSITEKTUR TRANSISI ERA: 100% ASSIGNMENT TANPA MERUSAK DATA HISTORIS** | | **7** |
| | 2.1 Tiga Era Karakteristik Dokumen SIPADI (Legacy, Hybrid, Modern SSOT) | | 7 |
| | 2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru) | | 7 |
| | 2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis) | | 7 |
| | 2.4 Kebijakan Data: Zero Database Alteration & Proteksi Arsip | | 8 |
| | 2.5 Diagram Resolusi Data (Dual-Engine Read Adapter) | Diagram 4 | 8 |
| **BAB 3** | **ALUR MODUL REKAM (SURAT KELUAR, MEMO, SURAT MASUK & SURAT TUGAS)** | | **9** |
| | 3.1 Perekaman Surat Keluar (Internal & Eksternal) | | 9 |
| | 3.2 Perekaman Memorandum Elektronik (Tata Kelola Memo Mandiri & Kode MM) | | 9 |
| | 3.3 Perekaman Surat Masuk Eksternal (Scan PDF, Sekretariat & Agenda Masuk) | Diagram 5 | 10 |
| | 3.4 Perekaman Surat Tugas | | 11 |
| | 3.5 Validasi Tujuan (Kepada), Tembusan (Jabatan Saja) & Rantai Pemeriksa | | 11 |
| | 3.6 Activity Diagram Modul Rekam | Diagram 6 | 12 |
| **BAB 4** | **ALUR MODUL KOTAK PROSES (DRAFT, PERSETUJUAN, FINALISASI & STATUS)** | | **13** |
| | 4.1 Tahap 1: Draft & Penataan Urutan Pemeriksa (Surat Keluar vs Memo) | | 13 |
| | 4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa & Approval Memo) | | 13 |
| | 4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code Sah) | | 13 |
| | 4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi | | 14 |
| | 4.5 Sequence Diagram Kotak Proses | Diagram 7 | 14 |
| **BAB 5** | **ALUR SURAT & MEMORANDUM (MASUK, TEMBUSAN, DISPOSISI)** | | **15** |
| | 5.1 Distribusi Otomatis ke Kotak Masuk & Tembusan (Surat & Memorandum) | | 15 |
| | 5.2 Manajemen Status Baca (Tracking Unread → Read) | | 15 |
| | 5.3 Rantai Disposisi Berjenjang (Surat Masuk Eksternal & Disposisi Memo) | | 15 |
| | 5.4 Flowchart Alur Distribusi & Disposisi | Diagram 8 | 16 |
| **BAB 6** | **ALUR MODUL ARSIP SIPADI** | | **17** |
| | 6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip | | 17 |
| | 6.2 Hak Keterbacaan Dokumen (Unit Kerja vs Korporasi) | | 17 |
| | 6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi | | 17 |
| | 6.4 Flowchart Modul Arsip SIPADI | Diagram 9 | 18 |
| **BAB 7** | **ALUR MODUL BATAL (SURAT KELUAR & MEMORANDUM)** | | **19** |
| | 7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah | | 19 |
| | 7.2 Dampak Transaksional & Sistematis Pembatalan | | 19 |
| | 7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan | | 20 |
| | 7.4 Siklus Status Dokumen SIPADI | Diagram 10 | 20 |
| | 7.5 Flowchart Tata Kelola Pembatalan Dokumen | Diagram 11 | 21 |
| **BAB 8** | **CLASS DIAGRAM & MODEL ENTITY RELATIONSHIP SIPADI** | | **22** |
| | 8.1 Model Inti Transaksi Surat, Memorandum & Surat Masuk | | 22 |
| | 8.2 Model Arsitektur SSOT Jabatan | | 22 |
| | 8.3 Model Master Organisasi & Penugasan | | 22 |
| | 8.4 Model Entity Relationship Arsitektur SIPADI | Diagram 12 | 23 |

---

## BAB 1: Peta Global Sistem, Multi-Assignment & Tata Kelola Aktor

### 1.1 Gambaran Umum & Siklus Dokumen SIPADI
SIPADI (*Sistem Informasi Pengarsipan Digital*) adalah platform enterprise terpadu tata kelola persuratan elektronik dan arsip digital di lingkungan **PT Sang Hyang Seri**. Sistem mengintegrasikan seluruh siklus hidup dokumen:
1. **Perancangan (*Drafting*)**: Pembuatan surat keluar, memorandum, dan surat tugas oleh konseptor, serta pencatatan surat masuk dari pihak eksternal.
2. **Pemeriksaan (*Review & Verification*)**: Verifikasi substansi berjenjang oleh satu atau lebih pemeriksa sesuai hierarki organisasi.
3. **Pengesahan (*Sign & Approval*)**: Penandatanganan elektronik resmi berbasis QR Code verifikasi integritas dokumen.
4. **Distribusi (*Delivery*)**: Pengiriman instan ke Kotak Masuk penerima utama (*Kepada*), tembusan (*Tembusan*), dan arsip unit kerja.
5. **Tindak Lanjut (*Disposition*)**: Pelaksanaan disposisi instruktif multi-level dari jajaran Direksi, Kepala Divisi, hingga staf pelaksana.
6. **Penyimpanan Permanen (*Archiving*)**: Penguncian dokumen menjadi arsip statis yang tidak dapat diubah (*immutable*).

---

### 1.2 Konsep Multi-Assignment (Definitif, Plh, Plt)
Dalam struktur organisasi PT Sang Hyang Seri, satu individu pegawai (`tb_karyawan`) dapat memegang lebih dari satu penugasan jabatan (`tb_jabatan_assignment`):
- **Definitif**: Jabatan struktural tetap pegawai (contoh: *VP Asset & Information Technology*).
- **Plh (Pelaksana Harian)**: Penugasan sementara saat pejabat definitif berhalangan sementara (contoh: *Plh. Direktur Operasi & Komersial*).
- **Plt (Pelaksana Tugas)**: Penugasan jabatan lowong hingga pejabat definitif ditetapkan secara definitif (contoh: *Plt. Direktur Keuangan & SDM*).

Saat login, pegawai yang memiliki lebih dari 1 penugasan aktif memilih jabatan mana yang akan digunakan pada sesi tersebut. Seluruh aksi pembuatan, paraf, dan tanda tangan dokumen dikaitkan ke **Assignment ID**, bukan ke identitas personal pegawai secara lepas.

---

### 1.3 Matriks Aktor Sistem & Wewenang

| Peran Aktor | Deskripsi Peran | Hak Akses Utama di SIPADI |
| :--- | :--- | :--- |
| **User Biasa (Staf / Konseptor)** | Pegawai yang menyusun draf dokumen dan pelaksana tugas. | Mengakses menu Rekam (Surat Keluar, Memo, Tugas), mengelola draf di Kotak Proses, membaca dokumen masuk, melaksanakan atau meneruskan disposisi bawahan, dan mencari arsip. |
| **Sekretaris Pendamping** | Petugas pendamping Direksi atau pimpinan unit kerja. | Menerima dan merekam Surat Masuk eksternal (scan PDF dan input agenda), memverifikasi agenda masuk pimpinan, membantu menyusun draf pimpinan (tanpa hak eksekusi TTE), dan memantau disposisi. |
| **PIC Backdate** | Pengendali kuota penomoran tanggal lampau (*backdate*). | Mengelola alokasi kuota tanggal mundur (Surat Keluar, Memo, Surat Masuk) via modul KuotaBackdate, memantau riwayat audit log pemakaian kuota, dan memiliki hak baca arsip menyeluruh. |
| **Superadmin** | Administrator teknis dan master tata kelola sistem. | Mengelola data karyawan, struktur jabatan dan hierarki (tb_hirarki), manajemen assignment jabatan, konfigurasi kop surat dan format nomor otomatis, serta audit trail pembatalan dokumen. |
| **Pemeriksa (Reviewer)** | Atasan langsung atau pejabat penelaah substansi dokumen. | Memeriksa draf di Kotak Proses Persetujuan, memberi catatan koreksi/revisi, menyetujui paraf berjenjang, dan memantau status draf. |
| **Penandatangan (Signer)** | Pejabat berwenang penandatanganan dokumen (Direksi / VP). | Menyetujui dokumen final, membubuhkan tanda tangan elektronik (TTE QR Code) via konfirmasi passphrase, dan menerbitkan nomor definitif dokumen. |
| **Penerima Dokumen** | Pejabat atau unit kerja pada kolom Tujuan (*Kepada*). | Menerima dokumen di Kotak Masuk (status Unread → Read), mempelajari naskah, dan menerbitkan lembar disposisi turunan ke pejabat bawahan. |
| **Penerima Tembusan** | Pejabat struktural pada kolom Salinan (*Tembusan*). | Menerima salinan dokumen sah di folder Tembusan secara informatif (hanya baca, tanpa hak menerbitkan disposisi turunan). |

---

### 1.4 Flowchart Alur Global SIPADI

![Peta Global Alur Sistem SIPADI](diagrams/01_peta_global_alur_sipadi.svg)

```mermaid
flowchart TD
    Start(["Login Akun SIPADI"]) --> CheckRole{"Memiliki > 1 Jabatan Aktif?"}
    CheckRole -- "Ya" --> SwitchRole["Pilih Sesi Jabatan Aktif (Definitif / Plh / Plt)"]
    CheckRole -- "Tidak" --> SingleRole["Gunakan Jabatan Default"]
    SwitchRole --> Dashboard["Dashboard Utama SIPADI"]
    SingleRole --> Dashboard
    Dashboard ==> HubMenu{"Pilih Menu Aktivitas"}
    HubMenu --> M_Rekam["Menu Rekam: Surat Keluar, Memo, Surat Masuk"]
    HubMenu --> M_KotakProses["Menu Kotak Proses: Draft, Persetujuan, Finalisasi TTE"]
    HubMenu --> M_Inbox["Menu Surat & Memo: Masuk, Keluar, Tembusan, Disposisi"]
    HubMenu --> M_Arsip["Menu Arsip: Pencarian Dokumen & Unduh PDF Sah"]
    HubMenu --> M_Batal["Menu Batal: Pembatalan Resmi Dokumen Terbit"]
```

---

### 1.5 Alur Aktivitas & Peran Aktor SIPADI

Setiap aktor di lingkungan SIPADI memiliki batasan operasional dan alur kerja yang terstandarisasi:

1. **Alur User Biasa (Staf / Konseptor / Pejabat Struktural)**:
   - **Pembuatan Naskah**: Membuka Menu Rekam untuk merancang Surat Keluar, Memorandum, atau Surat Tugas. Mengisi tujuan *Kepada*, *Tembusan* (jabatan struktural), dan memilih rantai pemeriksa.
   - **Siklus Draf**: Draf tersimpan di *Kotak Proses > Draft*. Jika dikembalikan oleh pemeriksa dengan catatan koreksi, konseptor memperbaikinya dan mengirim ulang.
   - **Penerimaan & Tindak Lanjut**: Menerima surat atau memo masuk di Kotak Masuk. Pegawai menandai baca (*Read*). Jika memiliki bawahan, pegawai dapat mengisi lembar disposisi untuk mendelegasikan tindak lanjut arahan.
   - **Akses Arsip**: Mencari dan mengunduh berkas PDF dokumen sah ber-QR Code untuk keperluan audit internal atau operasional harian.

2. **Alur Sekretaris Pendamping**:
   - **Penerimaan Fisik & Scan**: Menerima surat resmi fisik dari instansi luar (Kementerian, BUMN lain, vendor mitra) dan memindainya ke format PDF.
   - **Perekaman Agenda Masuk**: Mengakses menu Rekam Surat Masuk untuk menginput nomor asli surat luar, asal instansi, tanggal terima, dan mengunggah berkas PDF.
   - **Verifikasi Agenda Pimpinan**: Sistem secara otomatis mengenali relasi sekretaris dengan pimpinan melalui tabel `tb_hirarki`. Sekretaris memastikan kelengkapan berkas sebelum dipelajari oleh pimpinan.
   - **Dukungan Konsep Naskah**: Membantu menyusun draf surat keluar atau memorandum atas arahan pimpinan, namun hak eksekusi TTE tetap berada penuh pada pimpinan pribadi.

3. **Alur PIC Backdate**:
   - **Pengendalian Kuota Tanggal Lampau**: Menjaga integritas tata kelola penomoran dengan membatasi penerbitan tanggal mundur melalui modul `KuotaBackdate`.
   - **Alokasi Jatah Nomor**: Memberikan kuota backdate nomor surat keluar, memorandum, dan surat masuk sesuai permohonan resmi unit kerja.
   - **Audit Trail Pemakaian**: Memantau tabel `tb_history_kuota_backdate` untuk memastikan setiap pemotongan kuota memiliki dasar nomor SK/surat dan alasan yang sah.
   - **Monitoring Arsip Menyeluruh**: Memiliki hak akses arsip korporasi yang luas guna memverifikasi konsistensi kronologis naskah.

4. **Alur Superadmin**:
   - **Master Pengguna & Keamanan**: Menambah akun pegawai baru, mengelola hak akses, dan mereset kata sandi.
   - **Master Organisasi & Hirarki**: Mengelola master direktorat, divisi, unit kerja, dan hubungan hierarki atasan-bawahan (`tb_hirarki`).
   - **Tata Kelola Penugasan Jabatan**: Menerbitkan dan mengakhiri penugasan jabatan (Definitif, Plh, Plt).
   - **Format & Legalitas Dokumen**: Mengatur template kop surat resmi, formula penomoran dokumen, dan klasifikasi kode arsip.
   - **Audit Sistem & Validasi Pembatalan**: Memverifikasi pembatalan dokumen terbit sah (*void*) dan memeriksa log jejak audit sistem.

![Alur Aktivitas & Peran Aktor Sistem SIPADI](diagrams/10_alur_aktivitas_aktor_sipadi.svg)

```mermaid
flowchart TD
    subgraph Row1 ["BAGIAN I: OPERASIONAL PERSURATAN & PENDAMPINGAN"]
        direction LR
        subgraph Aktor1 ["👤 1. USER BIASA (STAF / KONSEPTOR)"]
            direction TB
            A1(["Mulai Sesi Login"]) --> A2["Menu Rekam: Susun Draf Surat/Memo"]
            A2 --> A3["Kotak Proses: Pantau / Perbaiki Draf"]
            A3 --> A4["Kotak Masuk: Baca Dokumen (Unread → Read)"]
            A4 --> A5{"Perlu Disposisi?"}
            A5 -- "Tidak" --> A6["Tindak Lanjut Mandiri"]
            A5 -- "Ya" --> A7["Kirim Disposisi ke Bawahan"]
            A6 --> A8["Menu Arsip: Unduh Berkas Sah"]
            A7 --> A8
        end
        subgraph Aktor2 ["👩‍💼 2. SEKRETARIS PENDAMPING"]
            direction TB
            B1(["Terima Surat Fisik / Eksternal"]) --> B2["Scan Dokumen Menjadi PDF Digital"]
            B2 --> B3["Rekam Surat Masuk & Unggah PDF"]
            B3 --> B4["Auto-Detect Sekretaris via tb_hirarki"]
            B4 --> B5["Bantu Susun Draf Pimpinan"]
            B5 --> B6["Pantau Lalu Lintas Disposisi"]
        end
    end
    subgraph Row2 ["BAGIAN II: PENGENDALIAN TANGGAL & ADMINISTRASI MASTER"]
        direction LR
        subgraph Aktor3 ["⏱️ 3. PIC BACKDATE"]
            direction TB
            C1(["Modul Kuota Backdate"]) --> C2["Alokasi Kuota Surat, Memo & Surat Masuk"]
            C2 --> C3["Validasi Dokumen Tanggal Lampau"]
            C3 --> C4["Sistem Potong Kuota Otomatis"]
            C4 --> C5["Audit Log tb_history_kuota_backdate"]
        end
        subgraph Aktor4 ["⚙️ 4. SUPERADMIN"]
            direction TB
            D1(["Panel Superadmin"]) --> D2["Kelola Akun Pegawai & Reset Akses"]
            D2 --> D3["Kelola Struktur Jabatan & tb_hirarki"]
            D3 --> D4["Kelola Assignment Jabatan (Definitif/Plh/Plt)"]
            D4 --> D5["Template Kop & Format Nomor Dokumen"]
            D5 --> D6["Audit Trail & Pembatalan Dokumen Terbit"]
        end
    end
    Row1 ==> Row2
```

---

### 1.6 Tata Kelola Pembuatan & Penambahan Assignment Jabatan (Dual-Entry Path)

Di SIPADI, satu jabatan dapat dipegang oleh pejabat definitif bersamaan dengan pejabat pelaksana tugas (Plt) atau pelaksana harian (Plh). Superadmin memiliki **dua jalur resmi (Dual-Entry Path)** untuk menambahkan penugasan jabatan (`tb_jabatan_assignment`):

1. **Jalur 1: Menu Utama Master Assignment Jabatan (`/superadmin/jabatan-assignment`)**:
   - Superadmin membuka menu *Assignment Jabatan* dan menekan tombol `+ Tambah Assignment`.
   - Superadmin memilih nama pegawai dari dropdown pencarian `karyawan_id`.
   - Memilih jabatan target, jenis penugasan (*Definitif / Plh / Plt*), menentukan tanggal mulai dan tanggal selesai (khusus Plh/Plt terjadwal), serta menginput nomor dan berkas SK legalitas.
   - Cocok digunakan saat melakukan rotasi, mutasi massal, atau penataan organisasi periodik.

2. **Jalur 2: Jalur Kontekstual dari Detail Karyawan (`/superadmin/karyawan/{id}`)**:
   - Superadmin membuka menu *Data Karyawan*, lalu mengklik profil detail pegawai yang dituju (`show`).
   - Pada panel **Riwayat Assignment Jabatan**, terdapat tombol langsung `+ Tambah Assignment`.
   - Mengklik tombol ini akan membuka formulir penugasan dengan identitas nama karyawan **sudah otomatis terkunci** (`selectedKaryawanId` dan parameter `return_context=show_karyawan`).
   - Setelah disimpan, sistem langsung mengarahkan kembali ke halaman profil detail karyawan tersebut secara mulus.
   - Cocok digunakan saat mengelola penugasan ad-hoc atau promosi perorangan.

3. **Jalur Otomatis saat Registrasi Pegawai Baru (`/superadmin/karyawan/create`)**:
   - Saat Superadmin mendaftarkan pegawai baru, sistem menyediakan field pemilihan *Jabatan Awal*.
   - Saat data akun disimpan, `JabatanAssignmentService` secara otomatis men-generate satu penugasan jabatan Definitif perdana sehingga pegawai langsung memiliki hak akses kerja saat login.

![Alur Penambahan Assignment Jabatan](diagrams/11_alur_penambahan_assignment_jabatan.svg)

```mermaid
flowchart TD
    subgraph PintuMasuk ["DUAL-ENTRY PATH PEMBUATAN ASSIGNMENT JABATAN"]
        direction LR
        subgraph Pintu1 ["🏛️ JALUR 1: MENU ASSIGNMENT"]
            direction TB
            J1_A["Buka Menu Assignment Jabatan"] --> J1_B["Klik Tombol '+ Tambah Assignment'"]
            J1_B --> J1_C["Pilih Pegawai dari Dropdown"]
        end
        subgraph Pintu2 ["👤 JALUR 2: DETAIL KARYAWAN"]
            direction TB
            J2_A["Buka Detail Karyawan (show)"] --> J2_B["Card 'Riwayat Assignment Jabatan'"]
            J2_B --> J2_C["Klik '+ Tambah Assignment'"]
            J2_C --> J2_D["Pegawai Terkunci Otomatis (return_context = show_karyawan)"]
        end
        subgraph Pintu3 ["✨ JALUR 3: KARYAWAN BARU"]
            direction TB
            J3_A["Registrasi Pegawai Baru"] --> J3_B["Pilih Jabatan Awal"]
            J3_B --> J3_C["Otomatis Assignment Definitif"]
        end
    end
    subgraph FormProses ["📋 PROSES FORMULIR & AKTIVASI SISTEM"]
        direction TB
        J1_C --> FP1["Pilih Jabatan Target & Jenis (Definitif / Plh / Plt)"]
        J2_D --> FP1
        FP1 --> FP2["Atur Periode: Mulai s.d. Selesai (Plh/Plt Terjadwal)"]
        FP2 --> FP3["Input Legalitas: Jenis SK, Nomor SK & Unggah Dokumen"]
        FP3 --> FP4["Simpan Data via JabatanAssignmentService"]
        FP4 --> FP5["Penyimpanan ke tb_jabatan_assignment & Snapshot Jabatan"]
        FP5 --> FP6(["Assignment Aktif: Tersedia di Sesi Pilihan Jabatan saat Login"])
    end
    PintuMasuk ==> FormProses
    J3_C -.-> FP6
```

---

## BAB 2: Arsitektur Transisi Era: 100% Assignment Tanpa Merusak Data Historis

### 2.1 Tiga Era Karakteristik Dokumen SIPADI
Untuk menjamin kesinambungan operasional korporasi tanpa kehilangan rekam jejak masa lalu, arsitektur data SIPADI mengakomodasi tiga era format dokumen:

1. **Era 1 (Legacy / Data Lama)**:
   - Metadata tujuan penerima disimpan dalam bentuk teks bebas multiline (`tujuan_surat`) atau tabel relasional lama (`tb_penerima_surat_keluar`, `tb_tembusan_surat_keluar`).
   - Belum memiliki relasi ke model assignment jabatan modern.

2. **Era 2 (Transisi / Hybrid)**:
   - Sebagian dokumen telah menggunakan ID pegawai (`karyawan_id`), namun belum sepenuhnya mengikat atribut penugasan (*Definitif / Plh / Plt*).

3. **Era 3 (Modern SSOT - 100% Assignment)**:
   - Seluruh tujuan (*Kepada*), salinan (*Tembusan*), pembuat (*Maker*), pemeriksa (*Reviewer*), dan penandatangan (*Signer*) disimpan secara strictly typed pada tabel kanonikal: `tb_document_recipients` dan `tb_document_actors`.
   - Menggunakan referensi tunggal `assignment_id` yang mencakup snapshot nama jabatan, unit kerja, nama pejabat, dan status penugasan.

---

### 2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru)
Setiap transaksi dokumen baru yang dibuat di lingkungan SIPADI wajib melalui gerbang penyimpanan tunggal (*Strict Write Path*):
- **100% Assignment Mandatory**: Draf tidak dapat disimpan tanpa `assignment_id` yang sah.
- **Isolasi Tembusan**: Tembusan hanya menyimpan jabatan struktural tanpa mencantumkan nama personal pegawai, guna mencegah kerancuan hierarki organisasi.
- **Snapshot Jabatan Otomatis**: Sistem mengunci kondisi jabatan pada saat dokumen diterbitkan, sehingga mutasi pegawai di kemudian hari tidak merusak keabsahan dokumen masa lalu.

---

### 2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis)
Untuk membaca dan mencetak dokumen masa lalu, SIPADI mengimplementasikan *Dual-Engine Read Adapter*:
- Sistem memeriksa ketersediaan data di tabel modern `tb_document_recipients`.
- Jika data ditemukan (Era 3), sistem langsung merender data berbasis assignment SSOT.
- Jika data tidak ditemukan (Era 1 & 2), adapter secara otomatis mengalihkan pembacaan ke tabel relasional lama atau teks bebas tanpa menimbulkan galat sistem (*zero-error fallback*).

---

### 2.4 Kebijakan Data: Zero Database Alteration & Proteksi Arsip
Sesuai standar operasional integritas data korporasi, tata kelola database SIPADI menganut asas **Strict Read-Only & Zero Schema Alteration**:
- Tidak diperkenankan melakukan perubahan skema, alter tabel, atau drop relasi historis.
- Arsip dokumen yang telah berstatus terbit sah (*SELESAI*) bersifat kekal (*immutable*) dan dilindungi dari modifikasi langsung.

---

### 2.5 Diagram Resolusi Data (Dual-Engine Read Adapter)

![Resolusi Data Dokumen Dual-Engine Read Adapter](diagrams/02_resolusi_data_era_dokumen.svg)

```mermaid
flowchart TD
    ReqDoc(["Buka Dokumen (Detail Web / Cetak PDF / Arsip)"]) --> CheckEngine{"Memiliki Data di tb_document_recipients?"}
    CheckEngine -- "Ya (Dokumen Baru)" --> Mod1["Baca tb_document_recipients (SSOT 100% Assignment)"]
    CheckEngine -- "Tidak (Dokumen Lama)" --> Leg1{"Cek Relasi Dokumen Lama"}
    Leg1 -- "Ada Relasi" --> Leg2["Fallback Relasional: tb_penerima_surat_keluar / tembusan"]
    Leg1 -- "Teks Saja" --> Leg3["Fallback Teks Bebas: tujuan_surat"]
    Mod1 --> UnifiedPayload["Standarisasi Payload Sesuai Format Era"]
    Leg2 --> UnifiedPayload
    Leg3 --> UnifiedPayload
    UnifiedPayload --> OutputFinal(["Tampilan Web Presisi / Cetak PDF Sah"])
```

---

## BAB 3: Alur Modul Rekam (Surat Keluar, Memo, Surat Masuk & Surat Tugas)

### 3.1 Perekaman Surat Keluar (Internal & Eksternal)
Menu Rekam Surat Keluar (`RekamSuratKeluarController`) digunakan untuk menyusun surat keluar resmi dengan dua klasifikasi tujuan:
1. **Surat kepada Eksternal**:
   - Ditujukan kepada pihak di luar korporasi (Kementerian BUMN, instansi pemerintah, BUMN lain, atau vendor rekanan).
   - Mendukung input tujuan kustom (*Free Text Destination*) dan kombinasi penerima internal jika diperlukan.
   - Tembusan mendukung gabungan instansi luar dan jabatan struktural internal.
2. **Surat kepada Internal**:
   - Ditujukan antar-unit kerja atau pejabat struktural di lingkungan PT Sang Hyang Seri.
   - Pemilihan tujuan (*Kepada*) dan salinan (*Tembusan*) wajib memilih dari daftar penugasan jabatan aktif.

---

### 3.2 Perekaman Memorandum Elektronik (Tata Kelola Memo Mandiri & Kode MM)
Memorandum merupakan instrumen persuratan resmi internal harian dengan volume operasional tertinggi di PT Sang Hyang Seri. Di SIPADI, Memorandum memiliki ekosistem mandiri yang dikelola oleh `RekamMemorandumController`:
- **Format Khusus Internal**: Ditujukan eksklusif antar-pejabat struktural internal perusahaan (Direksi, Kepala Divisi, General Manager, hingga Kepala Unit).
- **Kode Naskah Mandiri**: Menggunakan identifikasi naskah resmi `MM`.
- **Atribut Naskah**: Konseptor menentukan kode klasifikasi arsip, derajat urgensi/sifat surat (Biasa, Rahasia, Sangat Rahasia), perihal memorandum, dan tanggal surat (otomatis atau tanggal lampau bila memiliki kuota).
- **Editor Naskah Digital**: Penyusunan batang tubuh naskah dilakukan langsung pada Rich Text Editor (TinyMCE) dengan standar format korporat yang rapi.
- **Lampiran Digital**: Mendukung penambahan berkas lampiran digital (PDF, gambar, atau berkas pendukung teknis) yang otomatis diarsipkan bersama naskah memo.

---

### 3.3 Perekaman Surat Masuk Eksternal (Scan PDF, Sekretariat & Agenda Masuk)
Perekaman Surat Masuk (`RekamSuratMasukController`) menangani alur penerimaan surat resmi fisik atau surat elektronik dari pihak eksternal perusahaan:
1. **Penerimaan & Digitalisasi Fisik**: Petugas Sekretariat atau Bagian Umum menerima surat fisik, memeriksa kelengkapan stempel dan lampiran, lalu memindai (*scan*) seluruh lembar surat menjadi satu berkas PDF digital berkualitas tinggi.
2. **Input Metadata Surat Luar**: Petugas menginput informasi naskah luar ke form rekam:
   - **Nomor Asli Surat Eksternal**: Nomor definitif dari instansi pengirim.
   - **Asal Instansi / Pengirim**: Nama instansi, kementerian, atau korporasi luar.
   - **Tanggal Surat Asli**: Tanggal yang tertera pada naskah fisik eksternal.
   - **Tanggal Terima**: Tanggal resmi saat surat tiba dan diterima di Sekretariat.
   - **Perihal & Sifat Agenda**: Ringkasan isi surat dan derajat kecepatan penanganan.
   - **Unggah Berkas PDF**: File PDF hasil pemindaian diunggah ke penyimpanan terenkripsi sistem.
3. **Pemilihan Pejabat Tujuan & Deteksi Otomatis Sekretaris**:
   - Petugas memilih Pejabat Pimpinan tujuan (*BOD / BOD-1*).
   - **Resolusi Otomatis Sekretaris**: Sistem mengeksekusi penelusuran relasi `tb_hirarki` untuk mendeteksi akun Sekretaris yang mendampingi pejabat tujuan secara otomatis. Surat masuk akan dapat ditinjau lebih awal oleh sekretaris sebelum diajukan ke pimpinan.
4. **Penomoran Agenda Masuk & Distribusi**:
   - Sistem memanggil `GenerateNomorAgendaSuratMasuk` untuk menerbitkan Nomor Agenda Surat Masuk resmi.
   - Dokumen otomatis terdaftar di buku agenda masuk, tersimpan ke repositori arsip, dan masuk ke `tb_document_inbox` pimpinan yang dituju guna memicu lembar disposisi.

![Alur Perekaman Surat Masuk Eksternal & Disposisi](diagrams/12_alur_rekam_surat_masuk_eksternal.svg)

```mermaid
flowchart TD
    subgraph Tahap1 ["📬 1. PENERIMAAN & PEMINDAIAN SURAT FISIK"]
        direction TB
        SM1(["Terima Surat Fisik / Eksternal"]) --> SM2["Petugas Scan Berkas Menjadi PDF Digital"]
    end
    subgraph Tahap2 ["📝 2. PEREKAMAN METADATA"]
        direction TB
        SM2 --> SM3["Akses Menu Rekam > Surat Masuk"]
        SM3 --> SM4["Input Nomor Asli Surat Luar & Asal Instansi"]
        SM4 --> SM5["Input Tanggal Surat Asli & Tanggal Diterima"]
        SM5 --> SM6["Input Perihal, Sifat & Unggah PDF Scan"]
        SM6 --> SM7["Pilih Pejabat Tujuan (BOD / BOD-1)"]
        SM7 --> SM8["Sistem Auto-Detect Sekretaris via tb_hirarki"]
    end
    subgraph Tahap3 ["🔢 3. PENOMORAN AGENDA & DISTRIBUSI"]
        direction TB
        SM8 --> SM9{"Pilih Opsi Tanggal Masuk"}
        SM9 -- "Tanggal Mundur (Backdate)" --> SM10["Validasi Kuota & Catat ke tb_history_kuota_backdate"]
        SM9 -- "Tanggal Hari Ini (Otomatis)" --> SM11["Gunakan Tanggal Berjalan"]
        SM10 --> SM12["GenerateNomorAgendaSuratMasuk (Nomor Agenda Sah Terbit)"]
        SM11 --> SM12
        SM12 --> SM13["Dokumen Tersimpan ke tb_surat_masuk & Repositori Arsip"]
        SM13 --> SM14["Notifikasi Masuk ke DocumentInbox Pimpinan & Sekretaris"]
    end
    subgraph Tahap4 ["🎯 4. KAJIAN & RANTAI DISPOSISI"]
        direction TB
        SM14 --> SM15["Pimpinan Buka Surat Masuk di Menu Surat Masuk"]
        SM15 --> SM16["Pimpinan Isi Lembar Disposisi: Urgensi & Target Bawahan"]
        SM16 --> SM17(["Instruksi Disposisi Masuk ke Akun Bawahan"])
    end
```

---

### 3.4 Perekaman Surat Tugas
Perekaman Surat Tugas (`RekamSuratTugasController`) digunakan untuk menerbitkan surat perintah penugasan operasional pegawai:
- Menetapkan daftar pegawai atau personel pelaksana tugas.
- Menginput konsiderans dasar penugasan, lokasi tujuan pelaksanaan tugas, dan rentang tanggal penugasan.
- Menentukan rantai pemeriksa dan pejabat pengesah penugasan.

---

### 3.5 Validasi Tujuan (Kepada), Tembusan (Jabatan Saja) & Rantai Pemeriksa
Sebelum draf disimpan ke database, sistem menjalankan validasi ketat:
- **Tujuan (*Kepada*)**: Wajib terisi minimal 1 penugasan jabatan yang aktif.
- **Tembusan (*CC*)**: Wajib divalidasi bahwa hanya jabatan struktural yang disimpan, tanpa mengikat nama individu pegawai.
- **Pemeriksa (*Reviewers*)**: Wajib memilih minimal 1 pemeriksa. Mendukung penyusunan urutan verifikasi berjenjang (*sequential review chain*).
- **Penandatangan (*Signer*)**: Wajib memilih tepat 1 pejabat penandatangan dengan kode jabatan dan hak TTE yang valid.

---

### 3.6 Activity Diagram Modul Rekam

![Activity Diagram Modul Rekam](diagrams/03_modul_rekam_activity.svg)

```mermaid
flowchart TD
    R1([Buka Menu Rekam]) --> R2["Pilih Format: Surat Keluar / Memo / Surat Tugas"]
    R2 --> R3["Muat Identitas Unit Kerja Konseptor dari Assignment Aktif"]
    R3 --> R4["Isi Metadata: Perihal, Sifat Agenda, Klasifikasi Arsip"]
    R4 --> R5["Pilih Tujuan Kepada: Jabatan Internal / Instansi Eksternal"]
    R5 --> R6["Pilih Tembusan: HANYA Jabatan Saja (Tanpa Nama Pegawai)"]
    R6 --> R7["Pilih Rantai Pemeriksa & Signer"]
    R7 --> R8["Tulis Isi Dokumen & Unggah Berkas Lampiran"]
    R8 --> R9{"Pilih Aksi Pengiriman"}
    R9 -- "Simpan Draf" --> R_Draft["Tersimpan di Kotak Proses > Draft"]
    R9 -- "Kirim Persetujuan" --> R_Review["Masuk ke Kotak Proses > Persetujuan (Pemeriksa)"]
    R_Draft --> R_Done([Selesai Perekaman])
    R_Review --> R_Done
```

---

## BAB 4: Alur Modul Kotak Proses (Draft, Persetujuan, Finalisasi & Status)

### 4.1 Tahap 1: Draft & Penataan Urutan Pemeriksa (Surat Keluar vs Memo)
Setelah dokumen direkam:
- Dokumen berstatus **DRAFT** dan tersimpan di menu *Kotak Proses > Draft* konseptor.
- Konseptor dapat meninjau tata letak dokumen (*preview*), memperbarui urutan pemeriksa (*drag-and-drop hierarchy*), atau melakukan pembatalan draf sebelum dikirimkan.
- Alur berlaku setara untuk Surat Keluar (`tb_surat_keluar`) maupun Memorandum (`tb_memo`).

---

### 4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa & Approval Memo)
Saat konseptor menekan tombol *Kirim Persetujuan*, status berubah menjadi **MENUNGGU_PERSETUJUAN**:
- Dokumen masuk ke menu *Kotak Proses > Persetujuan* milik Pemeriksa Tahap 1.
- **Dua Opsi Keputusan Pemeriksa**:
  1. **Revisi (Return)**: Pemeriksa wajib mencantumkan catatan koreksi. Status dokumen berubah menjadi **REVISI** dan kembali ke menu draf konseptor untuk diperbaiki.
  2. **Setujui (Approve / Paraf)**: Pemeriksa membubuhkan persetujuan paraf hierarki. Dokumen secara otomatis berpindah ke antrean Pemeriksa Tahap berikutnya.
- Pada Memorandum, siklus persetujuan dikawal secara khusus oleh `MemoApprovalController` untuk memastikan seluruh rantai verifikasi unit kerja terpenuhi sebelum naskah mencapai penandatangan.

---

### 4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code Sah)
Setelah seluruh pemeriksa menyetujui, dokumen berstatus **SIAP_TTE** dan masuk ke menu *Kotak Proses > Finalisasi* milik Penandatangan:
- Pejabat penandatangan meninjau draf naskah final.
- Pejabat memasukkan kode keamanan (*Passphrase TTE*) untuk otorisasi penandatanganan resmi.
- Engine dokumen men-generate QR Code verifikasi unik berisikan signature digital, nomor dokumen, tanggal pengesahan, dan tautan verifikasi keabsahan dokumen.

---

### 4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi
Sesaat setelah TTE terkonfirmasi:
1. **Penomoran Definitif Otomatis**:
   - Untuk Surat Keluar: Menerbitkan nomor resmi korporasi sesuai formula format surat unit kerja.
   - Untuk Memorandum: Menerbitkan nomor memorandum resmi berformat kode `MM` (contoh: `015/MM/DIRUT/SHS/XI/2026`).
2. **Perubahan Status Menjadi SELESAI**: Dokumen terkunci permanen (*immutable*).
3. **Trigger Distribusi Otomatis**: Sistem secara otomatis mendistribusikan salinan digital dokumen ke Kotak Masuk penerima (*Kepada*), folder salinan (*Tembusan*), dan arsip unit kerja.

---

### 4.5 Sequence Diagram Kotak Proses

![Sequence Diagram Kotak Proses](diagrams/04_kotak_proses_sequence.svg)

```mermaid
sequenceDiagram
    autonumber
    actor K as Konseptor (Maker)
    actor P as Pemeriksa (Checker)
    actor S as Penandatangan (Signer)
    participant KP as Kotak Proses SIPADI
    participant DB as SSOT Database
    participant PDF as PDF Engine (TTE)

    Note over K,KP: TAHAP 1: PERANCANGAN DRAF
    K->>KP: Buka Menu Rekam & Susun Draf
    K->>KP: Atur Urutan Pemeriksa & Signer
    K->>KP: Klik 'Kirim Persetujuan'
    KP->>DB: Status: MENUNGGU_PERSETUJUAN (Reviewer Step 1)

    Note over P,KP: TAHAP 2: REVIEW BERJENJANG
    P->>KP: Akses Menu Kotak Proses > Persetujuan
    alt Perlu Perbaikan
        P->>KP: Input Catatan Koreksi & Klik 'Revisi'
        KP->>DB: Status: REVISI (Kembali ke Konseptor)
        K->>KP: Perbaiki Draf & Kirim Ulang
    else Setuju / Approved
        P->>KP: Klik 'Setujui' (Paraf Hierarki)
        KP->>DB: Update Step Berikutnya / Siap Signer
    end

    Note over S,PDF: TAHAP 3: FINALISASI TTE & PENOMORAN
    S->>KP: Akses Menu Kotak Proses > Finalisasi
    S->>KP: Verifikasi Dokumen & Konfirmasi TTE (Passphrase)
    KP->>PDF: Generate QR Code Sah & Stamping TTE
    KP->>DB: Terbitkan Nomor Dokumen Definitif
    KP->>DB: Status: SELESAI (Terbit Sah)

    KP-->>K: Notifikasi Dokumen Selesai
    KP-->>DB: Arsip Salinan Tersimpan
```

---

## BAB 5: Alur Surat & Memorandum (Masuk, Tembusan, Disposisi)

### 5.1 Distribusi Otomatis ke Kotak Masuk & Tembusan (Surat & Memorandum)
Saat dokumen resmi terbit sah, sistem mengeksekusi routing otomatis:
- **Kotak Masuk (*Inbox*)**: Ditujukan kepada pihak yang tercantum pada kolom *Kepada*. Dokumen memiliki hak untuk dipelajari dan ditindaklanjuti dengan disposisi ke bawahan.
- **Folder Tembusan (*CC*)**: Ditujukan kepada pejabat yang tercantum pada kolom *Tembusan*. Dokumen bersifat informatif (*Read-Only*) dan tidak memiliki tombol disposisi lanjutan.
- **Kotak Keluar**: Dokumen otomatis tercatat pada buku ekspedisi dokumen keluar konseptor dan unit kerja pembuat.

---

### 5.2 Manajemen Status Baca (Tracking Unread → Read)
Setiap naskah yang terdistribusi ke penerima dipantau secara real-time:
- Dokumen yang baru tiba berstatus **UNREAD** dengan indikator visual penanda dokumen baru.
- Saat penerima membuka detail dokumen, sistem otomatis mengubah status menjadi **READ** dan mencatat timestamp pembacaan pada log dokumen.

---

### 5.3 Rantai Disposisi Berjenjang (Surat Masuk Eksternal & Disposisi Memo)
Untuk menindaklanjuti arahan surat masuk eksternal maupun memorandum internal pimpinan:
1. **Pembuatan Disposisi Awal**: Pejabat penerima membuka dokumen sah di menu *Surat Masuk* atau *Memo Masuk*, lalu mengklik tombol *Buat Disposisi*.
2. **Formulir Lembar Disposisi**:
   - Memilih derajat urgensi penanganan: *Biasa*, *Penting*, atau *Segera*.
   - Menuliskan instruksi atau arahan kerja spesifik.
   - Memilih satu atau beberapa pejabat struktural bawahan tujuan disposisi.
3. **Disposisi Berjenjang (Multi-Level)**:
   - Dokumen disposisi masuk ke menu *Disposisi Masuk* milik pejabat bawahan.
   - Jika pejabat bawahan tersebut adalah pimpinan unit (misal: AVP / Manager), ia dapat membuat **Disposisi Lanjutan** ke staf pelaksana di bawahnya.
   - Seluruh histori disposisi tercatat dalam pohon rantai disposisi (*disposition hierarchy tree*) yang transparan dan dapat dipantau oleh pimpinan pemberi disposisi awal.

---

### 5.4 Flowchart Alur Distribusi & Disposisi

![Flowchart Alur Distribusi & Disposisi](diagrams/05_rantai_disposisi_flowchart.svg)

```mermaid
flowchart TD
    D_In([Dokumen Sah Diterbitkan]) --> D_Dist["Distribusi Otomatis Sistem"]
    D_Dist --> D_CC["Menu Tembusan (Informasi / Read-Only)"]
    D_Dist --> D_TO["Menu Surat Masuk / Memo Masuk (Unread)"]
    D_TO --> D_Read["Penerima Membuka & Mengkaji Dokumen"]
    D_Read --> D_Decide{"Perlu Disposisi ke Bawahan?"}
    D_Decide -- "Tidak (Mandiri)" --> D_DoneSelf["Selesaikan Tugas Mandiri Sesuai Kewenangan"]
    D_Decide -- "Ya (Disposisikan)" --> D_Form["Isi Lembar Disposisi: Urgensi, Instruksi & Target Bawahan"]
    D_Form --> D_Send["Kirim Disposisi (Tercatat di Disposisi Keluar)"]
    D_Send --> D_Sub["Muncul di Disposisi Masuk Bawahan"]
    D_Sub --> D_SubCheck{"Bawahan Perlu Disposisi Lanjutan?"}
    D_SubCheck -- "Ya" --> D_Form
    D_SubCheck -- "Tidak" --> D_Exec["Bawahan Eksekusi Instruksi Pekerjaan"]
    D_DoneSelf --> D_End([Siklus Persuratan Selesai])
    D_Exec --> D_End
```

---

## BAB 6: Alur Modul Arsip SIPADI

### 6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip
Modul Arsip SIPADI berfungsi sebagai repositori sentral dokumen digital perusahaan:
- Seluruh dokumen yang telah berstatus *SELESAI* (Surat Keluar, Memorandum, Surat Masuk, dan Surat Tugas) diarsipkan secara otomatis tanpa perlu proses pemindahan manual.
- Pengindeksan dokumen mengacu pada standar Master Kode Klasifikasi Arsip (`tb_kode_arsip`) guna mempermudah temu balik (*retrieval*) dokumen di masa mendatang.

---

### 6.2 Hak Keterbacaan Dokumen (Unit Kerja vs Korporasi)
Keamanan akses arsip diatur dengan matriks otorisasi:
- **Tingkat Unit Kerja**: Pegawai umum hanya dapat mencari dan membaca arsip dokumen yang melibatkan unit kerjanya (sebagai unit pembuat, penerima utama, atau tembusan).
- **Tingkat Korporasi**: Superadmin, Direksi, dan PIC Backdate memiliki wewenang keterbacaan menyeluruh terhadap seluruh arsip perusahaan guna kebutuhan pengawasan, audit kepatuhan, dan pelaporan manajerial.

---

### 6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi
Pengguna dapat mencari arsip dengan multi-kriteria pencarian:
- Nomor dokumen definitif atau nomor agenda surat masuk.
- Kata kunci pada judul perihal atau nama instansi pengirim.
- Rentang tanggal terbit dokumen.
- Klasifikasi kode arsip dan unit kerja pembuat.
- Pengguna yang berwenang dapat langsung mengunduh berkas PDF resmi berstempel QR Code valid.

---

### 6.4 Flowchart Modul Arsip SIPADI

![Flowchart Modul Arsip SIPADI](diagrams/06_modul_arsip_flowchart.svg)

```mermaid
flowchart TD
    A_Doc([Dokumen Terbit Sah / Selesai]) --> A_Snap["Snapshot Payload Dokumen & Recipient"]
    A_Snap --> A_Store["Simpan ke Repositori Arsip SIPADI (Immutable Archive)"]
    A_User([Pegawai Akses Menu Arsip]) --> A_Role{"Tingkat Akses Pegawai"}
    A_Role -- "Admin / PIC Backdate / Direksi" --> A_All["Dapat Akses Seluruh Arsip Korporasi"]
    A_Role -- "Unit Kerja Biasa" --> A_Unit["Hanya Akses Arsip Unit Kerja Sendiri"]
    A_Store --> A_Search["Pencarian Cepat & Filter Multi-Parameter"]
    A_All --> A_Search
    A_Unit --> A_Search
    A_Search --> A_Action{"Aksi Pengguna"}
    A_Action --> A_Preview["Pratinjau Dokumen Web"]
    A_Action --> A_Download["Unduh Berkas PDF Sah Ber-QR Code"]
```

---

## BAB 7: Alur Modul Batal (Surat Keluar & Memorandum)

### 7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah
Dalam operasional persuratan, SIPADI membedakan dua mekanisme pembatalan dokumen:
1. **Pembatalan Dokumen Draf (Belum Terbit Sah)**:
   - Dilakukan oleh konseptor saat dokumen masih berstatus *DRAFT* atau *REVISI*.
   - Tidak memerlukan persetujuan khusus pimpinan karena nomor definitif dokumen belum diterbitkan. Dokumen langsung berstatus **BATAL**.
2. **Pembatalan Dokumen Terbit Sah (*Void Official Document*)**:
   - Terjadi pada dokumen yang sudah berstatus *SELESAI* dan nomor dokumen telah terbit.
   - Hanya dapat diajukan oleh pembuat asli atau administrator dengan persetujuan pejabat penandatangan.
   - Wajib melampirkan alasan resmi pembatalan yang terekam dalam berita acara pembatalan sistem. Dokumen berubah status menjadi **BATAL_SAH**.

---

### 7.2 Dampak Transaksional & Sistematis Pembatalan
Eksekusi pembatalan dokumen terbit sah memicu transaksi atomik di database:
- Dokumen ditarik secara otomatis dari seluruh kotak masuk penerima (*Inbox*) dan kotak tembusan (*CC*).
- Tampilan dokumen di sistem dan berkas PDF diberikan tanda air (*watermark*) resmi bertuliskan **BATAL / VOID**.
- Seluruh tautan verifikasi TTE QR Code dokumen akan menampilkan informasi bahwa dokumen telah dinyatakan tidak berlaku lagi secara hukum perusahaan.

---

### 7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan
- Jika dokumen yang dibatalkan diterbitkan menggunakan kuota nomor tertentu (*backdate*), sistem secara otomatis mengembalikan kuota nomor ke akun unit kerja yang bersangkutan.
- Seluruh rincian aksi pembatalan (waktu eksekusi, identitas eksekutor, dan berita acara alasan) tercatat permanen dalam audit log keamanan sistem.

---

### 7.4 Siklus Status Dokumen SIPADI

![Siklus Status Dokumen SIPADI](diagrams/07_siklus_status_dokumen.svg)

```mermaid
stateDiagram-v2
    [*] --> DRAFT: Konseptor Membuat Dokumen
    DRAFT --> MENUNGGU_PERSETUJUAN: Konseptor Kirim Persetujuan
    DRAFT --> BATAL: Konseptor Membatalkan Draf

    MENUNGGU_PERSETUJUAN --> REVISI: Pemeriksa Minta Perbaikan
    REVISI --> MENUNGGU_PERSETUJUAN: Konseptor Kirim Ulang Perbaikan
    REVISI --> BATAL: Konseptor Membatalkan

    MENUNGGU_PERSETUJUAN --> SIAP_TTE: Seluruh Pemeriksa Setuju
    SIAP_TTE --> SELESAI: Penandatangan Konfirmasi TTE (QR Code Sah Terbit)

    SELESAI --> BATAL_SAH: Pembatalan Resmi Terbit Sah (Void)
    BATAL --> [*]
    BATAL_SAH --> [*]
    SELESAI --> [*]
```

---

### 7.5 Flowchart Tata Kelola Pembatalan Dokumen

![Flowchart Pembatalan Dokumen](diagrams/08_pembatalan_dokumen_flowchart.svg)

```mermaid
flowchart TD
    B_Start([Permohonan Pembatalan]) --> B_State{"Status Dokumen?"}
    B_State -- "Draft / Revisi" --> B_DraftCancel["Pembatalan Draf Langsung oleh Konseptor"]
    B_State -- "Selesai (Terbit Sah)" --> B_CheckAuth{"Cek Kewenangan: Konseptor Asli / Signer / Admin?"}
    B_CheckAuth -- "Tidak Berhak" --> B_Reject["❌ Ditolak: Tidak Memiliki Wewenang"]
    B_CheckAuth -- "Berwenang Sah" --> B_InputReason["📝 Input Alasan Resmi Berita Acara Pembatalan"]
    B_DraftCancel --> B_Exec(["Eksekusi Transaksi Database (Atomic Rollback)"])
    B_InputReason --> B_Exec
    B_Exec --> BA1["Ubah Status: BATAL / BATAL_SAH"]
    BA1 --> BA2["Tarik Dokumen dari Seluruh Kotak Masuk (Inbox / CC)"]
    BA2 --> BA3["Kunci Tampilan Dokumen dengan Cap Pembatalan (Watermark VOID)"]
    BA3 --> BA4["Kembalikan Kuota Nomor Dokumen (Bila Ada Kuota)"]
    BA4 --> BA5["Catat Riwayat Lengkap ke Audit Log Sistem"]
    BA5 --> B_Done([Dokumen Resmi Berstatus Batal])
```

---

## BAB 8: Class Diagram & Model Entity Relationship SIPADI

### 8.1 Model Inti Transaksi Surat, Memorandum & Surat Masuk
Arsitektur database SIPADI memisahkan entitas transaksi dokumen utama namun menyatukan mekanisme relasi penerima dan aktor:
- `SuratKeluar` (`tb_surat_keluar`): Menangani transaksi persuratan keluar eksternal dan internal.
- `Memo` (`tb_memo`): Menangani transaksi komunikasi memorandum resmi internal berformat `MM`.
- `SuratMasuk` (`tb_surat_masuk`): Menangani transaksi penerimaan surat eksternal dan buku agenda masuk.
- `SuratTugas` (`tb_surat_tugas`): Menangani surat perintah penugasan pegawai operasional.
- `Disposisi` (`tb_disposisi`): Menangani rantai instruksi berjenjang turunan dari surat masuk atau memorandum.

---

### 8.2 Model Arsitektur SSOT Jabatan
Hubungan antara pegawai dan jabatan dimediasi oleh model penugasan tunggal:
- `JabatanAssignment` (`tb_jabatan_assignment`): Menjadi jembatan antara pegawai (`tb_karyawan`) dan posisi struktural (`tb_jabatan`). Menyimpan status keaktifan, periode penugasan, nomor SK, dan penanda penugasan utama (*primary*).
- `DocumentRecipient` (`tb_document_recipients`): Menyimpan daftar tujuan (*TO*) dan tembusan (*CC*) berbasis `assignment_id` dengan nomor urut tampilan (*sequence*).
- `DocumentActor` (`tb_document_actors`): Menyimpan peran konseptor (*MAKER*), pemeriksa (*REVIEWER*), dan penandatangan (*SIGNER*) berbasis `assignment_id`.
- `DocumentInbox` (`tb_document_inbox`): Menangani status penerimaan dan pelacakan baca (*UNREAD / READ*) di kotak masuk pengguna.

---

### 8.3 Model Master Organisasi & Penugasan
- `Jabatan` (`tb_jabatan`): Posisi jabatan struktural perusahaan yang terikat pada unit direktorat (`tb_direktorat`) dan jenjang level jabatan (`tb_lvjabatan`).
- `Hirarki` (`tb_hirarki`): Menyimpan relasi atasan (`id_atas`) dan bawahan (`id_bawah`) yang menentukan alur verifikasi paraf berjenjang, rantai disposisi otomatis, serta deteksi sekretaris pendamping.

---

### 8.4 Model Entity Relationship Arsitektur SIPADI

![Model Entity Relationship Arsitektur SIPADI](diagrams/09_class_diagram_model.svg)

```mermaid
flowchart TD
    subgraph MasterIdentitas ["Master Pegawai & Penugasan"]
        Karyawan["tb_karyawan<br/>id_karyawan, nik, nama_karyawan, level_id"]
        Assignment["tb_jabatan_assignment<br/>id, karyawan_id, jabatan_id, status, is_primary"]
        Jabatan["tb_jabatan<br/>id_jabatan, nama_jabatan, direktorat_id"]
        Karyawan -->|Memiliki Penugasan| Assignment
        Jabatan -->|Ditugaskan ke| Assignment
    end

    subgraph TransaksiSSOT ["Jalur SSOT Dokumen Modern"]
        DocRecipient["tb_document_recipients<br/>document_id, assignment_id, type (TO/CC), sequence"]
        DocActor["tb_document_actors<br/>document_id, assignment_id, role (MAKER/REVIEWER/SIGNER)"]
        DocInbox["tb_document_inbox<br/>document_id, assignment_id, status (UNREAD/READ)"]
    end

    subgraph TransaksiDokumen ["Dokumen Inti SIPADI"]
        SuratKeluar["tb_surat_keluar<br/>id_surat_keluar, no_surat, perihal, status_surat"]
        Memo["tb_memo<br/>id_memo, no_memo, perihal, status_memo"]
        SuratTugas["tb_surat_tugas<br/>id_surat_tugas, no_surat_tugas, status"]
        Disposisi["Disposisi (Lembar Disposisi)<br/>id_disposisi, parent_id_disposisi, instruksi"]
    end

    Assignment -.->|Penerima Tugas| DocRecipient
    Assignment -.->|Aktor Persetujuan| DocActor

    DocRecipient --> SuratKeluar
    DocRecipient --> Memo
    DocRecipient --> SuratTugas

    DocActor --> SuratKeluar
    DocActor --> Memo
    DocActor --> SuratTugas

    SuratKeluar --> DocInbox
    Memo --> DocInbox
    DocInbox --> Disposisi
```


---

# PENUTUP: Komitmen Tata Kelola Digital & Integritas Dokumen PT Sang Hyang Seri

Implementasi platform enterprise **SIPADI** (*Sistem Informasi Pengarsipan Digital*) di lingkungan **PT Sang Hyang Seri** menandai transformasi fundamental dalam manajemen tata kelola persuratan korporat dari sistem manual berbasis kertas menjadi ekosistem elektronik terpadu yang modern, cepat, akuntabel, dan berintegritas tinggi.

### Tiga Pilar Strategis Keunggulan SIPADI:
1. **Kepastian Hukum & Otorisasi Sah Tanpa Batas Ruang**:
   Penerapan Tanda Tangan Elektronik (TTE) berbasis QR Code Kriptografis SHA-256 menjamin bahwa setiap naskah resmi—baik Surat Keluar eksternal, Memorandum internal, maupun Surat Perintah Tugas—memiliki kekuatan hukum penuh, terhindar dari pemalsuan fisik, serta dapat diverifikasi seketika oleh auditor maupun mitra eksternal (Kementerian BUMN dan instansi pemerintah).
2. **Kedaulatan & Keamanan Arsip Korporasi (*Immutability*)**:
   Melalui prinsip *Single Source of Truth* (SSOT) dan arsitektur data *read-only* bagi dokumen yang telah terbit sah (*SELESAI*), seluruh riwayat korespondensi bisnis korporasi terkunci secara permanen. Modifikasi langsung terhadap data masa lalu dicegah secara sistemik, menjamin kesiapan audit (*audit readiness*) kapan pun diperlukan.
3. **Efisiensi Rantai Birokrasi & Kolaborasi Multi-Peran**:
   Sistem multi-assignment mengakomodasi dinamika struktur kepemimpinan secara luwes (pejabat definitif, Plh, dan Plt) tanpa menimbulkan hambatan administrasi saat pimpinan penugasan luar atau cuti. Notifikasi kotak proses dan integrasi disposisi hierarkis memastikan setiap instruksi pimpinan dapat dieksekusi oleh unit pelaksana secara tepat waktu.

Dokumentasi arsitektur ini disusun sebagai pedoman baku operasional, pengembangan berkesinambungan, dan acuan teknis bagi seluruh insan PT Sang Hyang Seri demi mewujudkan tata kelola perusahaan yang bersih, transparan, dan berdaya saing tinggi.

# LAMPIRAN A: Suplemen Diagram Rekayasa Sistem

Lampiran ini memuat 10 diagram rekayasa perangkat lunak tambahan yang melengkapi 12 diagram sebelumnya, mencakup analisis berorientasi aliran data (DFD), pemodelan use case, flowchart percabangan keputusan, integritas kriptografi TTE, relasi fisik database (DRD), arsitektur class Laravel, hingga topologi infrastruktur server.

### A.1 DFD Level 0 (Context Diagram Global)
Diagram ini menggambarkan batas sistem SIPADI dengan 5 entitas eksternal yang saling berinteraksi: Instansi Luar, Direksi, Staf Konseptor/Pemeriksa, Sekretaris Pendamping, dan Publik Verifikator.

<!-- DIAGRAM_13_PLACEHOLDER -->

---

### A.2 DFD Level 1 (Aliran Data 5 Proses Inti SIPADI)
Diagram ini memetakan bagaimana data mengalir secara makro melintasi 5 subsistem inti persuratan dan berinteraksi dengan 4 kelompok repositori penyimpanan data (*Data Stores*).

<!-- DIAGRAM_14_PLACEHOLDER -->

---

### A.3 DFD Level 2 (Dekomposisi Kotak Proses & Perekaman Surat Masuk)
Diagram ini merinci aliran data internal pada dua modul yang paling kompleks: alur review paraf berjenjang dengan logika perbaikan draf, serta alur perekaman surat masuk luar lengkap dengan deteksi otomatis relasi sekretaris pendamping.

<!-- DIAGRAM_15_PLACEHOLDER -->

---

### A.4 UML Use Case Diagram Menyeluruh (5 Aktor SIPADI)
Diagram ini memetakan matriks interaksi fungsional dan batas hak akses (*authorization boundary*) untuk 5 aktor utama: Staf / User Biasa, Sekretaris Pendamping, Pimpinan / Penandatangan, PIC Backdate, dan Superadmin IT.

<!-- DIAGRAM_16_PLACEHOLDER -->

---

### A.5 Flowchart Percabangan Keputusan Kotak Proses (Decision Tree)
Diagram ini memberikan visualisasi pohon keputusan (*Decision Tree*) operasional: apa yang terjadi pada naskah saat opsi *Setuju*, *Minta Revisi*, atau *Tolak* dieksekusi oleh pemeriksa maupun pejabat penandatangan.

<!-- DIAGRAM_17_PLACEHOLDER -->

---

### A.6 Flowchart Integritas Hash SHA-256 & Verifikasi QR Code TTE
Diagram ini menjabarkan dua fase keamanan dokumen: fase internal pembangkitan hash SHA-256 dan penyematan QR Code pada naskah PDF, serta fase eksternal verifikasi keabsahan dokumen oleh auditor via pemindaian kamera ponsel cerdas (*smartphone*).

<!-- DIAGRAM_18_PLACEHOLDER -->

---

### A.7 DRD (Diagram Relasi Data / Physical Database ERD - Crow's Foot)
Diagram ini merupakan peta fisik tabel basis data MySQL SIPADI, menampilkan kunci utama (*Primary Key*), kunci asing (*Foreign Key*), serta kardinalitas relasi antar-tabel secara nyata.

<!-- DIAGRAM_19_PLACEHOLDER -->

---

### A.8 UML Class Diagram: Domain Models & Relasi Eloquent Laravel
Diagram ini memetakan struktur berorientasi objek (*Object-Oriented*) dari Model-Model Eloquent inti di backend Laravel, atribut propertinya, serta relasi method antar-model (`belongsTo`, `hasMany`, `morphMany`, `morphTo`).

<!-- DIAGRAM_20_PLACEHOLDER -->

---

### A.9 UML Class Diagram: Service, Action & Controller Architecture
Diagram ini menunjukkan penerapan prinsip arsitektur *Thin Controller, Fat Service* pada Laravel 12 di SIPADI, memisahkan lapisan kontrol HTTP dari lapisan logika bisnis, generator penomoran, enkripsi QR, dan alur kerja approval.

<!-- DIAGRAM_21_PLACEHOLDER -->

---

### A.10 Topologi Infrastruktur Server & Deployment Environment
Diagram ini menggambarkan arsitektur lingkungan hosting fisik aplikasi, mencakup klien peramban web dan seluler, gerbang firewall/reverse proxy Nginx, server aplikasi PHP 8.2, basis data MySQL, dan repositori berkas PDF terenkripsi.

<!-- DIAGRAM_22_PLACEHOLDER -->

# LAMPIRAN B: Panduan Logika Bisnis & Katalog Query SQL Kritis

Bagian ini diperuntukkan khusus bagi tim pengembang (*Developers*), Database Administrator (DBA), dan tim operasional IT sebagai acuan pemecahan masalah (*troubleshooting*) dan audit transaksi data.

### B.1 Formula Spesifikasi Format Penomoran Dokumen
SIPADI menerapkan standardisasi format penomoran dokumen resmi korporat berbasis formula otomatis:

1. **Format Surat Keluar Resmi**:
   ```text
   [NOMOR_URUT] / [KODE_UNIT_KERJA] / [KODE_KLASIFIKASI_ARSIP] / [BULAN_ROMAWI] / [TAHUN]
   Contoh: 042/SHS.01/KU.01.02/XI/2026
   ```
2. **Format Memorandum Internal (`MM`)**:
   ```text
   [NOMOR_URUT] / MM / [KODE_UNIT_KERJA] / [BULAN_ROMAWI] / [TAHUN]
   Contoh: 118/MM/IT.02/XI/2026
   ```
3. **Format Surat Perintah Tugas**:
   ```text
   [NOMOR_URUT] / ST / [KODE_UNIT_KERJA] / [BULAN_ROMAWI] / [TAHUN]
   Contoh: 015/ST/SDM.01/XI/2026
   ```
4. **Format Nomor Agenda Surat Masuk**:
   ```text
   AGM / [NOMOR_URUT_TAHUNAN] / [KODE_TUJUAN] / [TAHUN]
   Contoh: AGM/0854/DIRUT/2026
   ```

---

### B.2 Logika Dual-Engine Read Adapter (Transisi Data Historis vs SSOT)
Untuk memastikan data persuratan era lama tetap dapat dibaca tanpa menimbulkan galat sistem, SIPADI mengimplementasikan algoritma *Dual-Engine Resolution*:

```text
FUNGSI ResolveDocumentRecipients(dokumen):
    // 1. Prioritas Pertama: Cek Jalur Modern SSOT
    recipients = QUERY tb_document_recipients WHERE document_type = dokumen.type AND document_id = dokumen.id ORDER BY sequence ASC
    
    JIKA recipients TIDAK KOSONG MAKA:
        KEMBALIKAN recipients // Berhasil diselesaikan via Single Source of Truth
    AKHIR JIKA

    // 2. Prioritas Kedua: Fallback Relasional Era Menengah
    JIKA dokumen.type == 'SuratKeluar' DAN tabel tb_penerima_surat_keluar MEMILIKI DATA MAKA:
        legacyData = QUERY tb_penerima_surat_keluar WHERE surat_keluar_id = dokumen.id
        KEMBALIKAN AdaptToModernRecipientFormat(legacyData)
    AKHIR JIKA

    // 3. Prioritas Ketiga: Fallback Teks Bebas Era Legacy Awal
    JIKA dokumen.tujuan_surat TIDAK KOSONG MAKA:
        textLines = SplitByNewLine(dokumen.tujuan_surat)
        KEMBALIKAN ConvertLinesToMockRecipients(textLines)
    AKHIR JIKA

    KEMBALIKAN KoleksiKosong()
AKHIR FUNGSI
```

---

### B.3 Katalog Query SQL Kritis untuk Investigasi & Audit (DBA / DevOps)

#### Query 1: Pelacakan Jejak Audit Dokumen & Riwayat Persetujuan
Digunakan untuk menelusuri secara kronologis siapa yang membuat draf, siapa yang memverifikasi, waktu paraf, dan catatan revisi yang pernah diberikan:

```sql
SELECT 
    h.created_at AS waktu_aksi,
    k.nama AS nama_pegawai,
    j.nama_jabatan,
    h.action AS jenis_aksi,
    h.notes AS catatan_koreksi
FROM tb_history h
LEFT JOIN tb_jabatan_assignment ja ON h.assignment_id = ja.id
LEFT JOIN tb_karyawan k ON ja.id_karyawan = k.id
LEFT JOIN tb_jabatan j ON ja.id_jabatan = j.id
WHERE h.document_type = 'Memo' AND h.document_id = :id_memo
ORDER BY h.created_at ASC;
```

#### Query 2: Monitoring Dokumen Belum Dibaca (*UNREAD*) di Kotak Masuk Pimpinan
Digunakan oleh administrator untuk memantau surat masuk atau memo penting yang belum dibuka oleh pejabat struktural terkait:

```sql
SELECT 
    j.nama_jabatan,
    k.nama AS nama_pejabat,
    di.document_type,
    di.document_id,
    di.created_at AS waktu_distribusi,
    TIMESTAMPDIFF(HOUR, di.created_at, NOW()) AS jam_tertunda
FROM tb_document_inbox di
JOIN tb_jabatan_assignment ja ON di.assignment_id = ja.id
JOIN tb_karyawan k ON ja.id_karyawan = k.id
JOIN tb_jabatan j ON ja.id_jabatan = j.id
WHERE di.is_read = 0 
  AND ja.is_active = 1
ORDER BY jam_tertunda DESC;
```

#### Query 3: Pemetaan Penugasan Aktif (Definitif, Plh, Plt) & Sekretaris Pendamping
Digunakan untuk memvalidasi struktur hierarki aktif dan mendeteksi apakah suatu jabatan pimpinan telah terhubung dengan akun sekretaris pendampingnya:

```sql
SELECT 
    j_pimpinan.nama_jabatan AS jabatan_pimpinan,
    k_pimpinan.nama AS pejabat_pimpinan,
    ja_pimpinan.type AS jenis_penugasan,
    j_sekretaris.nama_jabatan AS jabatan_sekretaris,
    k_sekretaris.nama AS staf_sekretaris
FROM tb_hirarki h
JOIN tb_jabatan j_pimpinan ON h.id_atas = j_pimpinan.id
LEFT JOIN tb_jabatan_assignment ja_pimpinan ON ja_pimpinan.id_jabatan = j_pimpinan.id AND ja_pimpinan.is_active = 1
LEFT JOIN tb_karyawan k_pimpinan ON ja_pimpinan.id_karyawan = k_pimpinan.id
JOIN tb_jabatan j_sekretaris ON h.id_bawah = j_sekretaris.id
LEFT JOIN tb_jabatan_assignment ja_sekretaris ON ja_sekretaris.id_jabatan = j_sekretaris.id AND ja_sekretaris.is_active = 1
LEFT JOIN tb_karyawan k_sekretaris ON ja_sekretaris.id_karyawan = k_sekretaris.id
WHERE h.role_pendamping = 'Sekretaris';
```

#### Query 4: Health-Check Integritas Data (Deteksi Rekam Anomali / Orphan Records)
Query preventif untuk memeriksa kesehatan database, mendeteksi jika terdapat dokumen yang terbit sah namun kehilangan relasi aktor atau penerima:

```sql
-- Cek Dokumen Terbit Sah yang Tidak Memiliki Rekam Aktor Penandatangan (SIGNER)
SELECT 'SuratKeluar' AS tipe, id, nomor_surat, created_at 
FROM tb_surat_keluar sk
WHERE sk.status = 'SELESAI' 
  AND NOT EXISTS (
      SELECT 1 FROM tb_document_actors da 
      WHERE da.document_type = 'SuratKeluar' AND da.document_id = sk.id AND da.role = 'SIGNER'
  )
UNION ALL
SELECT 'Memo' AS tipe, id, nomor_memo, created_at 
FROM tb_memo m
WHERE m.status = 'SELESAI' 
  AND NOT EXISTS (
      SELECT 1 FROM tb_document_actors da 
      WHERE da.document_type = 'Memo' AND da.document_id = m.id AND da.role = 'SIGNER'
  );
```

# LAMPIRAN C: Laporan Kesehatan Sistem & Bug Tracking

Transparansi kondisi sistem merupakan prasyarat mutlak dalam tata kelola teknologi enterprise. Bagian ini menyajikan matriks kesehatan modul terkini, catatan bug yang telah tuntas diperbaiki, serta daftar isu terbuka (*known issues / backlog*) beserta mitigasinya.

### C.1 Matriks Status Kesehatan Sistem Terkini (System Health Matrix)

| Nama Modul / Komponen | Status Operasional | Tingkat Kesiapan | Catatan Keandalan |
|:---|:---|:---|:---|
| **Modul Rekam & Drafting** | **HEALTHY / STABIL** | Production Ready | Penyusunan Surat Keluar, Memorandum (`MM`), Surat Tugas, dan Surat Masuk berjalan optimal. |
| **Kotak Proses & Review Berjenjang** | **HEALTHY / STABIL** | Production Ready | Mekanisme paraf berurutan (*sequential review*), pengembalian draf revisi, dan finalisasi berfungsi akurat. |
| **Penerbitan TTE & QR Code** | **SECURE / STABIL** | Production Ready | Komputasi hash SHA-256 dan stamping QR Code pada berkas PDF sah bekerja presisi dan dapat diverifikasi publik. |
| **Distribusi & Disposisi Multi-Level** | **HEALTHY / STABIL** | Production Ready | Distribusi instan ke `tb_document_inbox` penerima (TO) dan tembusan (CC) serta alur disposisi hierarkis berjalan lancar. |
| **Pencarian & Repositori Arsip** | **HEALTHY / STABIL** | Production Ready | Penguncian status arsip (*read-only immutability*) dan pengunduhan berkas PDF resmi terproteksi dari perubahan. |
| **Dual-Engine Read Adapter** | **OPTIMAL / STABIL** | Production Ready | Resolusi data hibrida mampu membaca seluruh dokumen historis era terdahulu tanpa kendala *null reference*. |

---

### C.2 Log Bug Terselesaikan (Resolved Issues Log)

Berikut adalah daftar perbaikan teknis fundamental yang telah berhasil diselesaikan oleh tim pengembang:

1. **Resolusi Teks Terpotong pada Diagram Vektor (*SVG Clipping Fix*)**:
   * *Gejala Awal*: Garis batas kotak pada diagram flowchart memenggal baris teks terbawah (`• Tembusan: type = CC...`).
   * *Akar Masalah*: Engine Mermaid secara default tidak memperhitungkan *line-height* dan margin batas bawah saat membungkus teks multiline di dalam elemen SVG `foreignObject`.
   * *Tindakan Perbaikan*: Menerapkan injeksi gaya `foreignObject { overflow: visible !important; }`, penambahan padding bawah ekstra (`<br/>&nbsp;`), dan penyesuaian dimensi koordinat `rect` wadah sehingga teks memiliki ruang lega dan bebas terpotong.
2. **Penyelarasan Porsi Naskah Memorandum Elektronik**:
   * *Gejala Awal*: Dokumentasi arsitektur sebelumnya didominasi pembahasan surat keluar, sementara memorandum berformat `MM` kurang mendapatkan porsi proporsional.
   * *Tindakan Perbaikan*: Menyusun sub-bab khusus mengenai tata kelola memorandum mandiri, integrasi editor Rich Text TinyMCE, dan standarisasi siklus naskah `MM` setara dengan naskah keluar.
3. **Dokumentasi & Standardisasi Alur Perekaman Surat Masuk Eksternal**:
   * *Gejala Awal*: Belum tersedianya diagram dan panduan formal alur digitalisasi surat masuk luar dari pihak eksternal.
   * *Tindakan Perbaikan*: Menambahkan sub-bab 3.3, diagram alur perekaman surat masuk, serta mekanisme penelusuran relasi `tb_hirarki` untuk deteksi otomatis akun sekretaris pendamping.

---

### C.3 Daftar Isu Terbuka / Bug Backlog & Rencana Aksi (Open Issues & Action Plan)

Meskipun sistem inti berada dalam kondisi sehat (*production stable*), tim IT memetakan sejumlah area penyempurnaan berkesinambungan (*continuous improvement*):

| No | Identifikasi Masalah | Tingkat Dampak | Akar Masalah | Rencana Tindak Lanjut (*Action Plan*) |
|:---|:---|:---|:---|:---|
| 1 | **Optimasi Pencarian Metadata Dokumen Skala Besar** | *Medium* | Seiring bertambahnya ratusan ribu arsip, pencarian teks bebas pada kolom `perihal` dapat mengalami penurunan kecepatan respons jika hanya mengandalkan `LIKE %...%`. | Menambahkan indeks komposit pada `(status, created_at, tanggal_surat)` serta mempertimbangkan implementasi *Full-Text Search (FTS)* MySQL pada kolom ringkasan dan perihal. |
| 2 | **Notifikasi Real-Time Berbasis WebSocket / Push Notification** | *Low* | Pengguna saat ini mengandalkan *page refresh* berkala atau notifikasi email standar untuk mengetahui adanya surat masuk baru atau draf yang menunggu persetujuan. | Mengintegrasikan event-broadcasting Laravel (Laravel Reverb / Pusher) untuk memicu notifikasi *real-time badge counter* seketika di peramban pengguna. |
| 3 | **Kompresi Otomatis Berkas Pemindaian PDF Berukuran Sangat Besar** | *Low* | Sebagian petugas sekretariat mengunggah file PDF hasil scan fisik dengan resolusi sangat tinggi (>20MB) yang membebani ruang penyimpanan server. | Mengimplementasikan queue worker latar belakang (*Background Job*) menggunakan Ghostscript / PDFtk untuk mereduksi ukuran berkas PDF secara otomatis ke standar 300 DPI tanpa mengurangi keterbacaan teks. |

# LAMPIRAN D: Tanya-Jawab Teknis & Operasional (FAQ / Q&A)

Kumpulan solusi atas pertanyaan-pertanyaan yang paling sering diajukan oleh pengguna operasional, pimpinan, dan tim teknis IT:

### Q1: Bagaimana sistem menangani kondisi jika pejabat definitif sedang cuti atau penugasan luar kota dan ada naskah mendesak yang butuh TTE?
**Jawaban Teknis:**
SIPADI dirancang dengan arsitektur multi-assignment. Superadmin dapat mengaktifkan penugasan **Plh (Pelaksana Harian)** kepada pejabat pengganti melalui menu *Master Data > Assignment Jabatan*. Ketika akun Plh login, sistem akan menyediakan *Role Switcher* untuk masuk sebagai Plh jabatan pimpinan tersebut. Pejabat Plh memiliki hak penuh untuk memeriksa, memberikan paraf, dan mengeksekusi TTE. Pada naskah sah, sistem secara otomatis menyematkan titel resmi *"Plh. [Nama Jabatan]"* beserta QR Code validitasnya.

---

### Q2: Apakah aman melakukan restrukturisasi nama atau pemecahan divisi tanpa merusak arsip dokumen yang terbit tahun-tahun lalu?
**Jawaban Teknis:**
**Sangat aman.** Dokumen persuratan di SIPADI berstatus *immutable* (tidak dapat diubah setelah terbit). Saat dokumen disahkan, seluruh metadata penandatangan, nomor naskah, nama jabatan, dan salinan PDF tersimpan permanen. Pembaruan data pada tabel master jabatan atau mutasi pegawai di masa depan hanya berlaku untuk naskah-naskah baru, tanpa pernah mengubah catatan historis naskah masa lalu.

---

### Q3: Apa yang harus dilakukan jika naskah resmi terlanjur terbit sah (*SELESAI*) namun ditemukan kesalahan data fatal yang mengharuskan pencabutan?
**Jawaban Teknis:**
Sistem melarang keras penghapusan record (`DELETE`) dari basis data demi menjaga akuntabilitas audit. Solusinya adalah menggunakan **Menu Batal Surat / Batal Memo**:
1. Konseptor atau administrator mengajukan permohonan pembatalan resmi disertai alasan dan nomor Berita Acara Pembatalan.
2. Pejabat penandatangan memberikan otorisasi pembatalan.
3. Sistem secara otomatis mengubah status dokumen menjadi `BATAL_SAH`, menarik dokumen dari seluruh kotak masuk penerima, memberikan tanda air (*watermark*) **BATAL / VOID** pada berkas PDF, serta memperbarui respons URL QR Code bahwa dokumen tersebut tidak berlaku lagi secara hukum perusahaan.

---

### Q4: Bagaimana cara auditor eksternal memverifikasi keabsahan dokumen PDF SIPADI tanpa perlu memiliki akun login sistem?
**Jawaban Teknis:**
Auditor cukup mengarahkan kamera ponsel cerdas (*smartphone*) ke gambar **QR Code TTE** yang tercetak di sudut bawah dokumen PDF resmi. Peramban ponsel akan membuka tautan verifikasi publik resmi SIPADI (`https://sipadi.sanghyangseri.co.id/verify/doc/...`). Server SIPADI akan mengevaluasi hash kriptografis dan menampilkan halaman status keabsahan secara terbuka: nomor naskah, perihal, nama pejabat penandatangan sah, tanggal penandatanganan, dan status keberlakuan dokumen.

---

### Q5: Bagaimana jika pengguna membuka dokumen naskah terbitan tahun lama yang masih menggunakan format teks bebas tanpa relasi SSOT?
**Jawaban Teknis:**
Modul penampil (*viewer*) dan pencetak PDF SIPADI dilengkapi dengan **Dual-Engine Read Adapter**. Jika sistem mendeteksi bahwa dokumen lama tidak memiliki rekaman di `tb_document_recipients`, adapter secara transparan beralih membaca relasi lama atau mem-parsing string multiline `tujuan_surat`. Pengguna tetap dapat melihat dan mengunduh berkas tanpa pernah menemui galat *error 500* atau tampilan kosong.
