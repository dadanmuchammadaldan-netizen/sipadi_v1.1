const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const mdPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');

const content = `# BUKU PANDUAN DAN DOKUMENTASI LENGKAP ALUR SISTEM SIPADI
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
Dalam struktur organisasi PT Sang Hyang Seri, satu individu pegawai (\`tb_karyawan\`) dapat memegang lebih dari satu penugasan jabatan (\`tb_jabatan_assignment\`):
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
   - **Verifikasi Agenda Pimpinan**: Sistem secara otomatis mengenali relasi sekretaris dengan pimpinan melalui tabel \`tb_hirarki\`. Sekretaris memastikan kelengkapan berkas sebelum dipelajari oleh pimpinan.
   - **Dukungan Konsep Naskah**: Membantu menyusun draf surat keluar atau memorandum atas arahan pimpinan, namun hak eksekusi TTE tetap berada penuh pada pimpinan pribadi.

3. **Alur PIC Backdate**:
   - **Pengendalian Kuota Tanggal Lampau**: Menjaga integritas tata kelola penomoran dengan membatasi penerbitan tanggal mundur melalui modul \`KuotaBackdate\`.
   - **Alokasi Jatah Nomor**: Memberikan kuota backdate nomor surat keluar, memorandum, dan surat masuk sesuai permohonan resmi unit kerja.
   - **Audit Trail Pemakaian**: Memantau tabel \`tb_history_kuota_backdate\` untuk memastikan setiap pemotongan kuota memiliki dasar nomor SK/surat dan alasan yang sah.
   - **Monitoring Arsip Menyeluruh**: Memiliki hak akses arsip korporasi yang luas guna memverifikasi konsistensi kronologis naskah.

4. **Alur Superadmin**:
   - **Master Pengguna & Keamanan**: Menambah akun pegawai baru, mengelola hak akses, dan mereset kata sandi.
   - **Master Organisasi & Hirarki**: Mengelola master direktorat, divisi, unit kerja, dan hubungan hierarki atasan-bawahan (\`tb_hirarki\`).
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

Di SIPADI, satu jabatan dapat dipegang oleh pejabat definitif bersamaan dengan pejabat pelaksana tugas (Plt) atau pelaksana harian (Plh). Superadmin memiliki **dua jalur resmi (Dual-Entry Path)** untuk menambahkan penugasan jabatan (\`tb_jabatan_assignment\`):

1. **Jalur 1: Menu Utama Master Assignment Jabatan (\`/superadmin/jabatan-assignment\`)**:
   - Superadmin membuka menu *Assignment Jabatan* dan menekan tombol \`+ Tambah Assignment\`.
   - Superadmin memilih nama pegawai dari dropdown pencarian \`karyawan_id\`.
   - Memilih jabatan target, jenis penugasan (*Definitif / Plh / Plt*), menentukan tanggal mulai dan tanggal selesai (khusus Plh/Plt terjadwal), serta menginput nomor dan berkas SK legalitas.
   - Cocok digunakan saat melakukan rotasi, mutasi massal, atau penataan organisasi periodik.

2. **Jalur 2: Jalur Kontekstual dari Detail Karyawan (\`/superadmin/karyawan/{id}\`)**:
   - Superadmin membuka menu *Data Karyawan*, lalu mengklik profil detail pegawai yang dituju (\`show\`).
   - Pada panel **Riwayat Assignment Jabatan**, terdapat tombol langsung \`+ Tambah Assignment\`.
   - Mengklik tombol ini akan membuka formulir penugasan dengan identitas nama karyawan **sudah otomatis terkunci** (\`selectedKaryawanId\` dan parameter \`return_context=show_karyawan\`).
   - Setelah disimpan, sistem langsung mengarahkan kembali ke halaman profil detail karyawan tersebut secara mulus.
   - Cocok digunakan saat mengelola penugasan ad-hoc atau promosi perorangan.

3. **Jalur Otomatis saat Registrasi Pegawai Baru (\`/superadmin/karyawan/create\`)**:
   - Saat Superadmin mendaftarkan pegawai baru, sistem menyediakan field pemilihan *Jabatan Awal*.
   - Saat data akun disimpan, \`JabatanAssignmentService\` secara otomatis men-generate satu penugasan jabatan Definitif perdana sehingga pegawai langsung memiliki hak akses kerja saat login.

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
   - Metadata tujuan penerima disimpan dalam bentuk teks bebas multiline (\`tujuan_surat\`) atau tabel relasional lama (\`tb_penerima_surat_keluar\`, \`tb_tembusan_surat_keluar\`).
   - Belum memiliki relasi ke model assignment jabatan modern.

2. **Era 2 (Transisi / Hybrid)**:
   - Sebagian dokumen telah menggunakan ID pegawai (\`karyawan_id\`), namun belum sepenuhnya mengikat atribut penugasan (*Definitif / Plh / Plt*).

3. **Era 3 (Modern SSOT - 100% Assignment)**:
   - Seluruh tujuan (*Kepada*), salinan (*Tembusan*), pembuat (*Maker*), pemeriksa (*Reviewer*), dan penandatangan (*Signer*) disimpan secara strictly typed pada tabel kanonikal: \`tb_document_recipients\` dan \`tb_document_actors\`.
   - Menggunakan referensi tunggal \`assignment_id\` yang mencakup snapshot nama jabatan, unit kerja, nama pejabat, dan status penugasan.

---

### 2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru)
Setiap transaksi dokumen baru yang dibuat di lingkungan SIPADI wajib melalui gerbang penyimpanan tunggal (*Strict Write Path*):
- **100% Assignment Mandatory**: Draf tidak dapat disimpan tanpa \`assignment_id\` yang sah.
- **Isolasi Tembusan**: Tembusan hanya menyimpan jabatan struktural tanpa mencantumkan nama personal pegawai, guna mencegah kerancuan hierarki organisasi.
- **Snapshot Jabatan Otomatis**: Sistem mengunci kondisi jabatan pada saat dokumen diterbitkan, sehingga mutasi pegawai di kemudian hari tidak merusak keabsahan dokumen masa lalu.

---

### 2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis)
Untuk membaca dan mencetak dokumen masa lalu, SIPADI mengimplementasikan *Dual-Engine Read Adapter*:
- Sistem memeriksa ketersediaan data di tabel modern \`tb_document_recipients\`.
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
Menu Rekam Surat Keluar (\`RekamSuratKeluarController\`) digunakan untuk menyusun surat keluar resmi dengan dua klasifikasi tujuan:
1. **Surat kepada Eksternal**:
   - Ditujukan kepada pihak di luar korporasi (Kementerian BUMN, instansi pemerintah, BUMN lain, atau vendor rekanan).
   - Mendukung input tujuan kustom (*Free Text Destination*) dan kombinasi penerima internal jika diperlukan.
   - Tembusan mendukung gabungan instansi luar dan jabatan struktural internal.
2. **Surat kepada Internal**:
   - Ditujukan antar-unit kerja atau pejabat struktural di lingkungan PT Sang Hyang Seri.
   - Pemilihan tujuan (*Kepada*) dan salinan (*Tembusan*) wajib memilih dari daftar penugasan jabatan aktif.

---

### 3.2 Perekaman Memorandum Elektronik (Tata Kelola Memo Mandiri & Kode MM)
Memorandum merupakan instrumen persuratan resmi internal harian dengan volume operasional tertinggi di PT Sang Hyang Seri. Di SIPADI, Memorandum memiliki ekosistem mandiri yang dikelola oleh \`RekamMemorandumController\`:
- **Format Khusus Internal**: Ditujukan eksklusif antar-pejabat struktural internal perusahaan (Direksi, Kepala Divisi, General Manager, hingga Kepala Unit).
- **Kode Naskah Mandiri**: Menggunakan identifikasi naskah resmi \`MM\`.
- **Atribut Naskah**: Konseptor menentukan kode klasifikasi arsip, derajat urgensi/sifat surat (Biasa, Rahasia, Sangat Rahasia), perihal memorandum, dan tanggal surat (otomatis atau tanggal lampau bila memiliki kuota).
- **Editor Naskah Digital**: Penyusunan batang tubuh naskah dilakukan langsung pada Rich Text Editor (TinyMCE) dengan standar format korporat yang rapi.
- **Lampiran Digital**: Mendukung penambahan berkas lampiran digital (PDF, gambar, atau berkas pendukung teknis) yang otomatis diarsipkan bersama naskah memo.

---

### 3.3 Perekaman Surat Masuk Eksternal (Scan PDF, Sekretariat & Agenda Masuk)
Perekaman Surat Masuk (\`RekamSuratMasukController\`) menangani alur penerimaan naskah dinas fisik atau surat elektronik dari pihak eksternal perusahaan:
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
   - **Resolusi Otomatis Sekretaris**: Sistem mengeksekusi penelusuran relasi \`tb_hirarki\` untuk mendeteksi akun Sekretaris yang mendampingi pejabat tujuan secara otomatis. Surat masuk akan dapat ditinjau lebih awal oleh sekretaris sebelum diajukan ke pimpinan.
4. **Penomoran Agenda Masuk & Distribusi**:
   - Sistem memanggil \`GenerateNomorAgendaSuratMasuk\` untuk menerbitkan Nomor Agenda Surat Masuk resmi.
   - Dokumen otomatis terdaftar di buku agenda masuk, tersimpan ke repositori arsip, dan masuk ke \`tb_document_inbox\` pimpinan yang dituju guna memicu lembar disposisi.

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
Perekaman Surat Tugas (\`RekamSuratTugasController\`) digunakan untuk menerbitkan surat perintah penugasan operasional pegawai:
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
- Alur berlaku setara untuk Surat Keluar (\`tb_surat_keluar\`) maupun Memorandum (\`tb_memo\`).

---

### 4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa & Approval Memo)
Saat konseptor menekan tombol *Kirim Persetujuan*, status berubah menjadi **MENUNGGU_PERSETUJUAN**:
- Dokumen masuk ke menu *Kotak Proses > Persetujuan* milik Pemeriksa Tahap 1.
- **Dua Opsi Keputusan Pemeriksa**:
  1. **Revisi (Return)**: Pemeriksa wajib mencantumkan catatan koreksi. Status dokumen berubah menjadi **REVISI** dan kembali ke menu draf konseptor untuk diperbaiki.
  2. **Setujui (Approve / Paraf)**: Pemeriksa membubuhkan persetujuan paraf hierarki. Dokumen secara otomatis berpindah ke antrean Pemeriksa Tahap berikutnya.
- Pada Memorandum, siklus persetujuan dikawal secara khusus oleh \`MemoApprovalController\` untuk memastikan seluruh rantai verifikasi unit kerja terpenuhi sebelum naskah mencapai penandatangan.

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
   - Untuk Memorandum: Menerbitkan nomor memorandum resmi berformat kode \`MM\` (contoh: \`015/MM/DIRUT/SHS/XI/2026\`).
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
- Pengindeksan dokumen mengacu pada standar Master Kode Klasifikasi Arsip (\`tb_kode_arsip\`) guna mempermudah temu balik (*retrieval*) dokumen di masa mendatang.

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
- \`SuratKeluar\` (\`tb_surat_keluar\`): Menangani transaksi persuratan keluar eksternal dan internal.
- \`Memo\` (\`tb_memo\`): Menangani transaksi komunikasi memorandum resmi internal berformat \`MM\`.
- \`SuratMasuk\` (\`tb_surat_masuk\`): Menangani transaksi penerimaan naskah dinas eksternal dan buku agenda masuk.
- \`SuratTugas\` (\`tb_surat_tugas\`): Menangani surat perintah penugasan pegawai operasional.
- \`Disposisi\` (\`tb_disposisi\`): Menangani rantai instruksi berjenjang turunan dari surat masuk atau memorandum.

---

### 8.2 Model Arsitektur SSOT Jabatan
Hubungan antara pegawai dan jabatan dimediasi oleh model penugasan tunggal:
- \`JabatanAssignment\` (\`tb_jabatan_assignment\`): Menjadi jembatan antara pegawai (\`tb_karyawan\`) dan posisi struktural (\`tb_jabatan\`). Menyimpan status keaktifan, periode penugasan, nomor SK, dan penanda penugasan utama (*primary*).
- \`DocumentRecipient\` (\`tb_document_recipients\`): Menyimpan daftar tujuan (*TO*) dan tembusan (*CC*) berbasis \`assignment_id\` dengan nomor urut tampilan (*sequence*).
- \`DocumentActor\` (\`tb_document_actors\`): Menyimpan peran konseptor (*MAKER*), pemeriksa (*REVIEWER*), dan penandatangan (*SIGNER*) berbasis \`assignment_id\`.
- \`DocumentInbox\` (\`tb_document_inbox\`): Menangani status penerimaan dan pelacakan baca (*UNREAD / READ*) di kotak masuk pengguna.

---

### 8.3 Model Master Organisasi & Penugasan
- \`Jabatan\` (\`tb_jabatan\`): Posisi jabatan struktural perusahaan yang terikat pada unit direktorat (\`tb_direktorat\`) dan jenjang level jabatan (\`tb_lvjabatan\`).
- \`Hirarki\` (\`tb_hirarki\`): Menyimpan relasi atasan (\`id_atas\`) dan bawahan (\`id_bawah\`) yang menentukan alur verifikasi paraf berjenjang, rantai disposisi otomatis, serta deteksi sekretaris pendamping.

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
\`
`;

fs.writeFileSync(mdPath, content, 'utf8');
console.log('Master Markdown written to', mdPath);
console.log('Total characters:', content.length);
