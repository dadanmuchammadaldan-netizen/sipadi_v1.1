# BUKU PANDUAN DAN DOKUMENTASI LENGKAP ALUR SISTEM SIPADI
### PT SANG HYANG SERI (Member of ID FOOD)
*(Sistem Informasi Pengarsipan Digital)*

---

## DAFTAR ISI

1. [BAB 1: Peta Global Sistem & Prinsip Multi-Assignment](#bab-1-peta-global-sistem--prinsip-multi-assignment)
   - 1.1 Gambaran Umum & Siklus Hidup Naskah Dinas SIPADI
   - 1.2 Konsep Multi-Assignment (Definitif, Plh, Plt, Tim Khusus)
   - 1.3 Matriks Aktor Sistem & Wewenang
   - 1.4 Global System Flowchart
2. [BAB 2: Arsitektur Transisi Era: 100% Assignment Tanpa Merusak Data Historis](#bab-2-arsitektur-transisi-era-100-assignment-tanpa-merusak-data-historis)
   - 2.1 Tiga Era Karakteristik Dokumen SIPADI
   - 2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru)
   - 2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis)
   - 2.4 Kebijakan Data: Zero Database Alteration & Proteksi Arsip Lampau
   - 2.5 Diagram Resolusi Data (New vs Legacy Fallback)
3. [BAB 3: Alur Modul Rekam (Drafting s.d. Kirim Naskah)](#bab-3-alur-modul-rekam-drafting-sd-kirim-naskah)
   - 3.1 Perekaman Surat Keluar (Internal & Eksternal)
   - 3.2 Perekaman Memorandum Elektronik
   - 3.3 Perekaman Surat Tugas & Surat Masuk
   - 3.4 Validasi Tujuan (Kepada), Tembusan, dan Rantai Pemeriksa
   - 3.5 Activity Diagram Modul Rekam
4. [BAB 4: Alur Modul Kotak Proses (Review s.d. Terbit Sah)](#bab-4-alur-modul-kotak-proses-review-sd-terbit-sah)
   - 4.1 Tahap 1: Draft & Penataan Urutan (Manual vs Hierarki Otomatis)
   - 4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa)
   - 4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code)
   - 4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi
   - 4.5 Sequence Diagram & Activity Diagram Kotak Proses
5. [BAB 5: Alur Surat Penerima s.d. Disposisi](#bab-5-alur-surat-penerima-sd-disposisi)
   - 5.1 Distribusi ke Kotak Masuk (Kepada vs Tembusan)
   - 5.2 Manajemen Status Baca (Tracking Unread -> Read)
   - 5.3 Rantai Disposisi Berjenjang (Direksi -> VP -> AVP -> Staf)
   - 5.4 Monitoring Arahan & Status Tindak Lanjut
   - 5.5 Flowchart Rantai Disposisi
6. [BAB 6: Alur Modul Arsip Digital](#bab-6-alur-modul-arsip-digital)
   - 6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip
   - 6.2 Hak Keterbacaan Dokumen (Unit Sendiri vs Seluruh Unit)
   - 6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi
   - 6.4 Flowchart Modul Arsip
7. [BAB 7: Alur Modul Pembatalan (Document Cancellation Lifecycle)](#bab-7-alur-modul-pembatalan-document-cancellation-lifecycle)
   - 7.1 Pembatalan Naskah Draft vs Pembatalan Naskah Terbit Sah
   - 7.2 Dampak Sistematis Pembatalan
   - 7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan
   - 7.4 State Transition Diagram & Flowchart Pembatalan
8. [BAB 8: Class Diagram & Model Entity Relationship](#bab-8-class-diagram--model-entity-relationship)
   - 8.1 Model Inti Transaksi Naskah Dinas
   - 8.2 Model Arsitektur Modern Canonical
   - 8.3 Model Master Organisasi & Penugasan
   - 8.4 Comprehensive Class Diagram (Mermaid)

---

## BAB 1: Peta Global Sistem & Prinsip Multi-Assignment

### 1.1 Gambaran Umum & Siklus Hidup Naskah Dinas SIPADI
SIPADI (*Sistem Informasi Pengarsipan Digital*) adalah platform terpadu tata kelola naskah dinas elektronik dan arsip digital di lingkungan **PT Sang Hyang Seri (Member of ID FOOD)**. Sistem mengintegrasikan seluruh siklus hidup dokumen:
1. **Perancangan (*Drafting*)**: Pembuatan naskah dinas oleh konseptor.
2. **Pemeriksaan (*Review & Verification*)**: Verifikasi substansi berjenjang oleh satu atau lebih pemeriksa.
3. **Pengesahan (*Sign & Approval*)**: Penandatanganan elektronik resmi berbasis QR Code verifikasi.
4. **Distribusi (*Delivery*)**: Pengiriman instan ke Kotak Masuk penerima (*Kepada*) dan tembusan (*Tembusan*).
5. **Tindak Lanjut (*Disposition*)**: Pelaksanaan disposisi instruktif multi-level dari pimpinan ke bawahan.
6. **Penyimpanan Permanen (*Archiving*)**: Penguncian dokumen menjadi arsip statis yang tidak dapat diubah (*immutable*).

---

### 1.2 Konsep Multi-Assignment (Definitif, Plh, Plt, Tim Khusus)
Dalam struktur organisasi PT Sang Hyang Seri, satu individu pegawai (`tb_karyawan`) dapat memegang lebih dari satu penugasan jabatan (`tb_jabatan_assignment`):
- **Definitif**: Jabatan struktural tetap pegawai (contoh: *VP Asset & Information Technology*).
- **Plh (Pelaksana Harian)**: Penugasan sementara saat pejabat definitif berhalangan sementara (contoh: *Plh. Direktur Operasi & Komersial*).
- **Plt (Pelaksana Tugas)**: Penugasan jabatan lowong hingga pejabat definitif ditetapkan (contoh: *Plt. Direktur Keuangan & SDM*).
- **Tim Khusus / Gugus Tugas**: Penugasan fungsional ad-hoc (contoh: *Ketua Tim Task Force Penertiban Rumah Dinas*).

Saat login, pegawai yang memiliki $> 1$ penugasan aktif memilih jabatan mana yang akan digunakan pada sesi tersebut. Seluruh aksi pembuatan, paraf, dan tanda tangan dokumen dikaitkan ke **Assignment ID**, bukan ke identitas personal pegawai secara lepas.

---

### 1.3 Matriks Aktor Sistem & Wewenang

| Peran Aktor | Deskripsi Peran | Hak Akses Utama |
| :--- | :--- | :--- |
| **Super Admin** | Pengelola infrastruktur sistem IT SIPADI. | Akses penuh pemeliharaan, konfigurasi master data, perbaikan data darurat, dan audit log. |
| **PIC Backdate** | Petugas khusus pengelola nomor & tanggal reservasi. | Mengelola kuota backdate nomor surat keluar dan dapat membaca seluruh arsip perusahaan. |
| **Konseptor / Pembuat** | Pegawai/staf yang merancang draf surat dinas atau memo. | Mengakses menu Rekam, mengelola draf naskah, mengubah urutan penerima/tembusan, mengirim naskah ke pemeriksa. |
| **Pemeriksa (Reviewer)** | Atasan langsung, VP, AVP, atau pejabat penelaah substansi. | Memeriksa draf di Kotak Proses, memberi catatan koreksi, menyetujui (*Approve*), atau mengembalikan (*Return/Revisi*). |
| **Penandatangan (Signer)** | Pejabat berwenang menandatangani surat (Direksi, Corsec, VP). | Menyetujui naskah final, membubuhkan TTE QR Code, menerbitkan nomor surat resmi. |
| **Sekretaris Pendamping** | Sekretaris yang ditugaskan mendampingi Direksi/Pimpinan. | Memantau kotak proses pimpinan yang didampingi, membantu menyiapkan draf (tanpa hak eksekusi TTE pimpinan). |
| **Penerima Dokumen** | Pegawai/unit kerja yang tercantum pada kolom `Kepada`. | Menerima naskah di Kotak Masuk, membaca dokumen sah, dan membuat lembar disposisi turunan. |
| **Penerima Tembusan** | Pegawai/unit kerja yang tercantum pada kolom `Tembusan`. | Menerima salinan naskah di Kotak Masuk/Tembusan (hanya baca, tanpa hak disposisi lanjutan). |

---

### 1.4 Global System Flowchart

![Global System Flowchart](diagrams/01_peta_global_alur_sipadi.svg)

```mermaid
flowchart TD
    Start(["Pengguna Masuk / Login"]) --> MultiCheck{"Memiliki > 1<br/>Assignment Aktif?"}
    MultiCheck -- "Ya" --> SwitchRole["Pilih Sesi Assignment Jabatan"]
    MultiCheck -- "Tidak" --> Dashboard["Masuk ke Dashboard Utama"]
    SwitchRole --> Dashboard

    Dashboard --> MenuSwitch{"Pilih Menu Aktivitas"}

    MenuSwitch -- "Menu Rekam" --> ModulRekam["MODUL REKAM<br/>(Penyusunan Draf Surat/Memo)"]
    MenuSwitch -- "Menu Kotak Proses" --> ModulKotakProses["MODUL KOTAK PROSES<br/>(Pemeriksaan & Penandatanganan)"]
    MenuSwitch -- "Menu Surat / Memo" --> ModulKotakMasuk["MODUL KOTAK MASUK<br/>(Penerimaan & Rantai Disposisi)"]
    MenuSwitch -- "Menu Arsip" --> ModulArsip["MODUL ARSIP DIGITAL<br/>(Repositori Dokumen Sah)"]
    MenuSwitch -- "Menu Batal" --> ModulBatal["MODUL PEMBATALAN<br/>(Pembatalan Dokumen Terbit)"]

    ModulRekam -->|Kirim Naskah| ModulKotakProses
    ModulKotakProses -->|TTE Sah Terbit| AutoDistribute["Distribusi Otomatis Sistem"]

    AutoDistribute -->|Kirim ke Penerima & Tembusan| ModulKotakMasuk
    AutoDistribute -->|Simpan Snapshot Permanen| ModulArsip
```

---

## BAB 2: Arsitektur Transisi Era: 100% Assignment Tanpa Merusak Data Historis

### 2.1 Tiga Era Karakteristik Dokumen SIPADI
Untuk memastikan sistem tidak mengalami inkonsistensi saat membaca dokumen yang dibuat pada tahun-tahun berbeda, SIPADI membagi karakteristik dokumen menjadi 3 era:

1. **Era 1: Dokumen Legacy (Awal Sistem s.d. Awal 2026)**
   - Dicatat langsung berbasis `karyawan_id` dan `jabatan_id` polos.
   - Tidak memiliki kolom `assignment_id` pada tabel transaksi.
   - Menggunakan tabel legacy: `tb_penerima_surat_keluar`, `tb_tembusan_suratkeluar`, kolom `pemeriksa_id`, dan `penandatangan_id`.
2. **Era 2: Dokumen Transisi (Pertengahan 2026)**
   - Mulai diperkenalkan `assignment_id`, namun sistem masih melakukan *dual-write* parsial ke tabel lama dan tabel baru.
3. **Era 3: Dokumen Modern (Standar Masa Depan SIPADI)**
   - 100% berbasis **Jabatan Assignment**.
   - Aktor naskah dicatat lengkap dalam `tb_document_actors` (Creator, Reviewer, Signer).
   - Seluruh tujuan dan tembusan tersimpan rapi dalam `tb_document_recipients` beserta snapshot label jabatan resmi saat terbit.
   - Kotak masuk menggunakan `tb_document_inbox`.

---

### 2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru)
**Prinsip Mutlak**: Mulai era modern, **TIDAK ADA LAGI ALUR SIMPAN GANDA**. Seluruh transaksi baru yang dibuat wajib melalui jalur *Assignment-First*:
- Konseptor wajib berstatus `JabatanAssignment::STATUS_AKTIF`.
- Rantai pemeriksa dan penandatangan disimpan ke `tb_document_actors`.
- Penerima dan tembusan disimpan ke `tb_document_recipients` dengan nomor sequence terurut rapi.
- Kolom legacy (`surat_keluar_penerima`, `tembusan_suratkeluar`) disinkronkan hanya sebagai replika sekunder otomatis oleh producer controller tanpa mengandalkan input manual dari pengguna.

---

### 2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis)
Sistem **tidak akan bingung** dalam membaca dokumen karena menerapkan pola **Single Reader with Fallback Adapter**:
1. **Langkah 1 (Cek Canonical Baru)**: Sistem memeriksa apakah dokumen memiliki data di `tb_document_actors` / `tb_document_recipients`.
   - *Jika ADA*: Sistem merender 100% data modern. Tidak melihat tabel lama.
2. **Langkah 2 (Graceful Fallback ke Data Legacy)**: Jika data canonical baru tidak ditemukan (karena dokumen diterbitkan pada era lama):
   - Sistem beralih secara pasif (*read-only*) membaca `tb_penerima_surat_keluar`, `tb_tembusan_suratkeluar`, atau teks multiline lampau.
   - Data historis tetap utuh dan sempurna ditampilkan di layar web maupun cetakan PDF tanpa merusak struktur database.

---

### 2.4 Kebijakan Data: Zero Database Alteration
Seluruh perbaikan, penyesuaian alur, dan transisi era dilakukan pada lapisan logika aplikasi (Application Layer Services & Adapters), **tanpa pernah mengubah struktur tabel (*ALTER TABLE*), tanpa migration destruktif, dan tanpa menghapus data lampau**.

---

### 2.5 Diagram Resolusi Data (New vs Legacy Fallback)

![Diagram Resolusi Data](diagrams/02_resolusi_data_era_dokumen.svg)

```mermaid
flowchart TD
    ReqRead(["Permintaan Buka Dokumen<br/>(Web Detail / Cetak PDF / Arsip)"]) --> CheckDocRec{"Apakah Dokumen Memiliki Data di<br/>tb_document_recipients / tb_document_actors?"}

    CheckDocRec -- "Ya (Dokumen Era Baru)" --> RenderModern["Gunakan Alur Baru (100% Assignment SSOT):<br/>- Ambil Jabatan & Nama dari DocumentRecipient<br/>- Hormati sequence urutan tersimpan<br/>- Format Tembusan: HANYA Jabatan Assignment"]
    
    CheckDocRec -- "Tidak (Dokumen Era Historis)" --> CheckLegacy{"Apakah Dokumen Memiliki Relasi Legacy?<br/>(tb_penerima_surat_keluar / tb_tembusan_suratkeluar)"}

    CheckLegacy -- "Ada Data Relasi Lama" --> RenderLegacyRel["Gunakan Fallback Legacy Relasional:<br/>- Baca Karyawan & Jabatan historis<br/>- Render ke tampilan web/PDF secara aman"]
    CheckLegacy -- "Hanya Ada Teks Multiline" --> RenderLegacyText["Gunakan Fallback Teks Bebas:<br/>- Parse baris per baris teks tujuan/tembusan<br/>- Render ke dokumen cetak"]

    RenderModern --> OutputPDF["Tampilkan Dokumen / Cetak PDF Sah"]
    RenderLegacyRel --> OutputPDF
    RenderLegacyText --> OutputPDF
```

---

## BAB 3: Alur Modul Rekam (Drafting s.d. Kirim Naskah)

### 3.1 Perekaman Surat Keluar (Internal & Eksternal)
Menu Rekam Surat Keluar digunakan untuk membuat surat dinas resmi dengan dua format:
1. **Surat kepada Eksternal**:
   - Ditujukan kepada instansi di luar perusahaan (Holding ID FOOD, Kementerian BUMN, vendor, dsb.).
   - Mendukung input tujuan manual (*Custom Free Text*) dan penerima internal jika diperlukan.
   - Tembusan mendukung gabungan instansi eksternal dan jabatan internal.
2. **Surat kepada Internal**:
   - Ditujukan antar-unit kerja/pejabat struktural di lingkungan PT Sang Hyang Seri.
   - Pilihan tujuan (*Kepada*) dan tembusan memilih langsung dari daftar **Jabatan Assignment Aktif**.

### 3.2 Perekaman Memorandum Elektronik
Memorandum digunakan untuk nota dinas internal:
- Format tujuan (*Kepada*) dan *Tembusan* berupa penugasan internal.
- Konseptor mengisi perihal, sifat surat (Biasa, Rahasia, Sangat Rahasia), isi memo via TinyMCE editor, dan lampiran berkas digital (PDF, gambar, dokumen pendukung).

### 3.3 Perekaman Surat Tugas & Surat Masuk
- **Surat Tugas**: Perekaman surat perintah penugasan pegawai (Personel yang ditugaskan, dasar penugasan, lokasi tugas, dan periode tanggal penugasan).
- **Surat Masuk**: Pencatatan surat dinas yang diterima dari pihak luar oleh unit Sekretariat untuk diagendakan dan diteruskan disposisinya ke Direksi/Pimpinan terkait.

### 3.4 Validasi Tujuan (Kepada), Tembusan, dan Rantai Pemeriksa
Sebelum draf disimpan, controller menjalankan validasi ketat:
- **Tujuan (*Kepada*)**: Wajib terisi minimal 1 penerima yang valid.
- **Pemeriksa (*Reviewers*)**: Wajib memilih minimal 1 pemeriksa. Mendukung urutan paralel bertingkat (*sequential chain*).
- **Penandatangan (*Signer*)**: Wajib memilih 1 pejabat penandatangan yang memiliki kode jabatan aktif.

---

### 3.5 Activity Diagram Modul Rekam

![Activity Diagram Modul Rekam](diagrams/03_modul_rekam_activity.svg)

```mermaid
flowchart TD
    A([Konseptor Membuka Menu Rekam]) --> B[Pilih Format Dokumen: Memo / Surat Keluar / Surat Tugas]
    B --> C[Isi Metadata: Kode Arsip, Sifat, Perihal, Tanggal]
    C --> D[Pilih Tujuan 'Kepada' via Dropdown Assignment / Ketik Custom]
    D --> E[Pilih 'Tembusan' via Dropdown Assignment / Ketik Custom]
    E --> F[Tentukan Rantai Pemeriksa & Urutkan Pemeriksa]
    F --> G[Pilih Pejabat Penandatangan dengan Kode Jabatan Valid]
    G --> H[Tulis Isi Dokumen & Unggah Berkas Lampiran]
    H --> I{Pilih Aksi Pengiriman}
    
    I -- "Simpan Draf" --> J["Status: DRAFT<br/>(Tersimpan di Kotak Proses Draf Konseptor)"]
    I -- "Kirim Persetujuan" --> K["Status: MENUNGGU_PERSETUJUAN<br/>(Notifikasi Masuk ke Pemeriksa Pertama)"]
    
    J --> End([Selesai Perekaman])
    K --> End
```

---

## BAB 4: Alur Modul Kotak Proses (Review s.d. Terbit Sah)

Kotak Proses merupakan ruang kerja elektronik (*electronic workspace*) untuk mengawal dokumen dari perancangan hingga pengesahan.

### 4.1 Tahap 1: Draft & Penataan Urutan
Saat dokumen berstatus `DRAFT` atau `REVISI`:
- Konseptor dapat memperbarui isi naskah, mengubah perihal, dan mengganti lampiran.
- **Fitur Ubah Urutan**: Konseptor dapat membuka modal *Ubah Urutan Tujuan* maupun *Ubah Urutan Tembusan*.
- Menggunakan tombol panah (▲ / ▼) untuk menaikkan/menurunkan posisi penerima secara manual. Urutan teratas otomatis menjadi nomor urut 1 pada cetakan PDF.

### 4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa)
Saat naskah dikirim, status berubah menjadi `MENUNGGU_PERSETUJUAN`:
- **Rantai Pemeriksa Berurutan (*Sequential Review Chain*)**: Dokumen masuk ke kotak proses Pemeriksa Urutan 1. Setelah disetujui, berpindah ke Pemeriksa Urutan 2, dan seterusnya.
- **Pemberian Catatan**: Pemeriksa dapat menuliskan catatan/paraf review pada tab *Catatan Surat*.
- **Opsi Revisi (Return)**: Jika naskah belum sesuai, pemeriksa mengklik *Revisi/Kembalikan ke Konseptor*. Status berubah menjadi `REVISI`, dan notifikasi dikirimkan kembali ke konseptor untuk diperbaiki.

### 4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code)
Setelah seluruh pemeriksa menyetujui:
- Status dokumen berubah menjadi `MENUNGGU_TTD`.
- Naskah muncul di Kotak Proses menu *Persetujuan / Penandatanganan* pada akun pejabat penandatangan.
- Pejabat penandatangan memeriksa isi final naskah.
- Pejabat mengklik tombol **Tanda Tangani / Setujui**.
- Sistem memverifikasi integritas dokumen dan membubuhkan TTE berbasis **QR Code Resmi SIPADI** yang memuat tanda tangan digital penandatangan.

### 4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi
Sesaat setelah penandatanganan sukses dieksekusi:
1. **Penomoran Otomatis**: Nomor surat resmi definitif digenerate sesuai format naskah dinas PT Sang Hyang Seri:
   `[Nomor]/[Kode]/[Unit]/[Bulan]/[Tahun]`.
2. **Penguncian Dokumen**: Status berubah menjadi `SELESAI`. Naskah tidak dapat diubah lagi.
3. **Penerbitan PDF Final**: Berkas PDF final ber-QR Code di-generate dan disimpan ke penyimpanan permanen.
4. **Trigger Distribusi Otomatis**: Sistem secara otomatis membuat entri `tb_document_inbox` untuk seluruh akun penerima pada `Kepada` dan `Tembusan`.

---

### 4.5 Sequence Diagram Kotak Proses

![Sequence Diagram Kotak Proses](diagrams/04_kotak_proses_sequence.svg)

```mermaid
sequenceDiagram
    autonumber
    actor K as Konseptor (Pembuat)
    actor P as Pemeriksa (Reviewer)
    actor S as Penandatangan (Signer)
    participant C as KotakProses Controller
    participant DB as SIPADI Database
    participant PDF as PDF & QR Generator

    K->>C: Kirim Draf (submitAction = kirim)
    C->>DB: Update Status -> MENUNGGU_PERSETUJUAN
    C->>DB: Set Status Pemeriksa 1 -> PENDING
    C-->>P: Kirim Notifikasi Review Masuk

    Note over P,C: Tahap Review Pemeriksa
    P->>C: Buka Detail Naskah & Beri Catatan
    alt Perlu Perbaikan
        P->>C: Klik Kembalikan / Revisi
        C->>DB: Update Status -> REVISI
        C-->>K: Notifikasi Draf Dikembalikan
    else Disetujui
        P->>C: Klik Setujui Naskah
        C->>DB: Set Pemeriksa 1 -> APPROVED
        Note over C,DB: Jika ada Pemeriksa 2, lanjut ke Pemeriksa 2
        C->>DB: Update Status Dokumen -> MENUNGGU_TTD
        C-->>S: Notifikasi Dokumen Siap Ditandatangani
    end

    Note over S,C: Tahap Penandatanganan (TTE)
    S->>C: Klik Setujui & Tanda Tangani (TTE)
    C->>DB: Validasi Kode Jabatan & Status Aktif Penandatangan
    C->>PDF: Generate QR Code TTE & Nomor Surat Resmi Definitif
    C->>DB: Update Status -> SELESAI, Simpan Nomor Surat Sah
    C->>DB: Buat Record tb_document_inbox (Distribusi Otomatis)
    C-->>K: Notifikasi Dokumen Selesai Terbit
    C-->>S: Konfirmasi Berhasil Ditandatangani
```

---

## BAB 5: Alur Surat Penerima s.d. Disposisi

### 5.1 Distribusi ke Kotak Masuk (Kepada vs Tembusan)
Begitu dokumen diterbitkan sah (`SELESAI`):
- **Kepada (Penerima Utama)**: Masuk ke folder *Kotak Masuk / Agenda*. Penerima utama memiliki wewenang penuh untuk menindaklanjuti naskah dan membuat **Disposisi**.
- **Tembusan**: Masuk ke folder *Tembusan*. Hanya bersifat tembusan informasi (*for your information*) dan tidak dapat didisposisikan lebih lanjut.

### 5.2 Manajemen Status Baca (Tracking Unread -> Read)
Sistem mencatat interaksi penerima terhadap dokumen:
- Dokumen yang baru tiba berstatus **Belum Dibaca (*Unread*)** dengan visual badge penanda tebal.
- Saat penerima membuka halaman detail surat/memo pertama kali, sistem merekam stempel waktu baca (`read_at`), mengubah status menjadi **Sudah Dibaca (*Read*)**.
- Pengirim dan pimpinan dapat memantau riwayat siapa saja penerima yang sudah membaca atau belum membaca naskah.

### 5.3 Rantai Disposisi Berjenjang (Direksi -> VP -> AVP -> Staf)
Disposisi naskah dinas mengalir hierarkis sesuai komando manajemen PT Sang Hyang Seri:
1. **Disposisi Level 1 (Direksi)**: Direktur menerima surat/memo $\rightarrow$ Mengisi instruksi disposisi (misal: *"Tindak lanjuti segera sesuai kajian teknis"*) $\rightarrow$ Menunjuk VP terkait.
2. **Disposisi Level 2 (VP)**: VP menerima notifikasi disposisi masuk $\rightarrow$ Membaca instruksi Direktur $\rightarrow$ Meneruskan disposisi turunan ke AVP / Spv di bawah unitnya.
3. **Disposisi Level 3 (AVP / Pelaksana)**: Staf/Pelaksana menerima tugas dan melaksanakan pekerjaan teknis di lapangan.

---

### 5.4 Flowchart Rantai Disposisi

![Flowchart Rantai Disposisi](diagrams/05_rantai_disposisi_flowchart.svg)

```mermaid
flowchart TD
    DocFinal(["Dokumen Terbit Sah (SELESAI)"]) --> Distribute["Sistem Mendistribusikan ke Penerima"]
    
    Distribute --> InboxTembusan["Kotak Tembusan:<br/>Status: Tembusan Informasi (Read-Only)"]
    Distribute --> InboxKepada["Kotak Masuk (Penerima Utama):<br/>Status: Belum Dibaca (Unread)"]

    InboxKepada --> ReadEvent["Penerima Membuka Detail Dokumen<br/>Status Berubah: Sudah Dibaca (Read)"]
    ReadEvent --> DispChoice{"Apakah Dokumen Perlu Disposisi?"}

    DispChoice -- "Tidak" --> ActionDirect["Tindak Lanjut Langsung / Selesai"]
    DispChoice -- "Ya" --> CreateDisp["Buat Lembar Disposisi Baru:<br/>- Pilih Tingkat Urgensi (Biasa/Penting/Segera)<br/>- Tulis Petunjuk Arahan Tindak Lanjut<br/>- Pilih Pejabat/Staf Penerima Disposisi"]

    CreateDisp --> SendDisp["Kirim Disposisi"]
    SendDisp --> SubReceiver["Penerima Disposisi Menerima Notifikasi"]
    SubReceiver --> SubAction{"Apakah Perlu Disposisi Lanjutan?"}

    SubAction -- "Ya (Pimpinan Meneruskan ke Bawahan)" --> CreateDisp
    SubAction -- "Tidak (Staf Pelaksana Eksekusi)" --> DoTask["Laksanakan Pekerjaan & Unggah Bukti Tindak Lanjut"]
    DoTask --> FinishDisp(["Disposisi Dinyatakan Selesai"])
    ActionDirect --> FinishDisp
```

---

## BAB 6: Alur Modul Arsip Digital

### 6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip
Modul Arsip merupakan repositori digital sentral (*central digital repository*) tempat dokumen yang telah terbit resmi disimpan secara permanen. Pengarsipan dikelompokkan berdasarkan **Kode Klasifikasi Arsip** (contoh: *HKP.10.3* untuk Tata Kelola & Kontrak, *KU.01* untuk Keuangan, *SDM.02* untuk Ketenagakerjaan).

### 6.2 Hak Keterbacaan Dokumen (Unit Sendiri vs Seluruh Unit)
- **Pegawai Struktural / Staf**: Secara default hanya dapat mengakses dan mengunduh arsip dokumen yang melibatkan unit kerjanya (sebagai pembuat, pemeriksa, penandatangan, atau penerima/tembusan).
- **Direksi & Corporate Secretary**: Memiliki visibilitas strategis untuk meninjau arsip seluruh korporasi.
- **Super Admin & PIC Backdate**: Memiliki hak penelusuran audit terhadap seluruh arsip digital naskah dinas perusahaan.

### 6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi
Modul Arsip dilengkapi alat penyaring canggih:
- Filter rentang tanggal dokumen (*Date Range*).
- Pencarian kata kunci nomor surat, perihal, atau nama instansi eksternal.
- Filter berdasarkan nama penandatangan atau unit kerja pembuat.
- Tombol **Unduh PDF Arsip Sah** yang mengunduh berkas salinan resmi lengkap dengan lampiran dan tanda tangan QR Code yang valid.

---

### 6.4 Flowchart Modul Arsip

![Flowchart Modul Arsip](diagrams/06_modul_arsip_flowchart.svg)

```mermaid
flowchart TD
    A([Pengguna Membuka Menu Arsip]) --> B[Pilih Tab Kategori: Arsip Memo / Surat Keluar / Surat Tugas]
    B --> C{Evaluasi Hak Akses Akun}
    
    C -- "Pegawai / Staf Unit" --> D1["Filter Otomatis: Hanya Tampilkan Arsip Terkait Unit Pengguna"]
    C -- "Direksi / Corsec / PIC / Admin" --> D2["Tampilkan Seluruh Repositori Arsip Perusahaan"]

    D1 --> E[Masukkan Kriteria Pencarian: Kata Kunci Nomor / Perihal / Filter Tanggal]
    D2 --> E

    E --> F[Tampilkan Daftar Dokumen Sesuai Filter]
    F --> G{Pilih Tindakan Pengguna}
    
    G -- "Lihat Pratinjau Web" --> H[Buka Halaman Detail Riwayat Dokumen Lengkap]
    G -- "Unduh Berkas Resmi" --> I[Download Salinan PDF Asli Ber-QR Code]
    G -- "Ekspor Rekap" --> J[Download Laporan Data Arsip Excel/Spreadsheet]
```

---

## BAB 7: Alur Modul Pembatalan (Document Cancellation Lifecycle)

### 7.1 Pembatalan Naskah Draft vs Pembatalan Naskah Terbit Sah
Dalam operasional tata naskah dinas, pembatalan dokumen dipisahkan menjadi dua kategori:
1. **Pembatalan Dokumen Draf (Belum Terbit)**:
   - Dilakukan oleh konseptor atau pimpinan saat naskah masih berstatus `DRAFT`, `REVISI`, atau `MENUNGGU_PERSETUJUAN`.
   - Dokumen ditarik dari antrean proses dan ditandai tidak berlaku.
2. **Pembatalan Dokumen Terbit Sah (Sudah Memiliki Nomor Resmi)**:
   - Membutuhkan justifikasi/alasan pembatalan resmi yang jelas dan persetujuan dari pejabat yang berwenang (*Cancellation Policy Enforcement*).

### 7.2 Dampak Sistematis Pembatalan
Saat sebuah dokumen dibatalkan, sistem mengeksekusi serangkaian tindakan terisolasi:
- Status dokumen di database diubah menjadi `BATAL` / `CANCELED`.
- Dokumen **ditarik secara otomatis** dari Kotak Masuk seluruh penerima utama dan tembusan (`tb_document_inbox` dinonaktifkan/ditarik).
- Rantai lembar disposisi yang sedang berjalan otomatis dibekukan (*frozen*).
- Cetakan dokumen PDF yang diakses di masa depan secara otomatis diberi stempel watermark visual **"DOKUMEN TELAH DIBATALKAN"**.

### 7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan
- **Pengembalian Kuota Backdate**: Jika dokumen dibatalkan menggunakan kuota nomor reservasi (*backdate*), kuota nomor dikembalikan ke stok aktif sesuai kebijakan sistem agar dapat digunakan kembali secara tertib.
- **Audit Trail**: Seluruh detail pembatalan (waktu pembatalan, nama akun pembatal, dan alasan pembatalan) dicatat secara permanen di `tb_surat_keluar_catatan` atau tabel log pembatalan.

---

### 7.4 State Transition Diagram & Flowchart Pembatalan

![State Transition Diagram Siklus Status Dokumen](diagrams/07_siklus_status_dokumen.svg)

```mermaid
stateDiagram-v2
    [*] --> DRAFT: Konseptor Merekam Draf
    DRAFT --> MENUNGGU_PERSETUJUAN: Konseptor Kirim Naskah
    DRAFT --> BATAL: Konseptor Batalkan Draf

    MENUNGGU_PERSETUJUAN --> REVISI: Pemeriksa Minta Perbaikan
    REVISI --> MENUNGGU_PERSETUJUAN: Konseptor Kirim Ulang
    REVISI --> BATAL: Konseptor Batalkan Naskah

    MENUNGGU_PERSETUJUAN --> MENUNGGU_TTD: Seluruh Pemeriksa Setuju
    MENUNGGU_TTD --> SELESAI: Penandatangan Melakukan TTE
    MENUNGGU_TTD --> REVISI: Penandatangan Minta Perbaikan

    SELESAI --> BATAL: Pembatalan Resmi Pasca Terbit (Dengan Justifikasi)
    BATAL --> [*]
    SELESAI --> [*]: Arsip Permanen
```

![Flowchart Pembatalan Dokumen](diagrams/08_pembatalan_dokumen_flowchart.svg)

```mermaid
flowchart TD
    StartCancel(["Permohonan Pembatalan Dokumen"]) --> CheckStatus{"Status Dokumen Saat Ini"}
    
    CheckStatus -- "Draf / Revisi" --> ConfirmDraft["Konfirmasi Pembatalan Draf Langsung"]
    CheckStatus -- "Dokumen Terbit Sah (SELESAI)" --> CheckAuth{"Cek Kewenangan Akun Pembatal<br/>(Konseptor Asli / Pejabat Signer / Super Admin)"}

    CheckAuth -- "Tidak Berwenang" --> DenyCancel["Tolak: Anda Tidak Memiliki Hak Membatalkan Dokumen Ini"]
    CheckAuth -- "Berwenang" --> FormReason["Wajib Masukkan Alasan Pembatalan Resmi"]

    FormReason --> ExecCancel["Eksekusi Pembatalan Sistem:"]
    ConfirmDraft --> ExecCancel

    ExecCancel --> S1["1. Ubah status_surat / status_memo -> BATAL"]
    ExecCancel --> S2["2. Tarik Dokumen dari Kotak Masuk Penerima (Disable Inbox)"]
    ExecCancel --> S3["3. Bekukan Seluruh Rantai Disposisi Terkait"]
    ExecCancel --> S4["4. Beri Watermark 'DIBATALKAN' pada File PDF"]
    ExecCancel --> S5["5. Kembalikan Kuota Nomor (Bila Berasal dari Backdate)"]
    ExecCancel --> S6["6. Catat Jejak Audit Pembatalan di Riwayat Dokumen"]

    S1 --> DoneCancel(["Proses Pembatalan Selesai"])
    S2 --> DoneCancel
    S3 --> DoneCancel
    S4 --> DoneCancel
    S5 --> DoneCancel
    S6 --> DoneCancel
```

---

## BAB 8: Class Diagram & Model Entity Relationship

### 8.1 Model Inti Transaksi Naskah Dinas
- **`SuratKeluar`**: Entitas utama surat dinas eksternal maupun internal.
- **`Memo`**: Entitas naskah dinas memorandum elektronik.
- **`SuratTugas`**: Entitas surat penugasan operasional karyawan.
- **`SuratMasuk`**: Entitas surat dinas masuk dari pihak luar.

### 8.2 Model Arsitektur Modern Canonical
- **`DocumentActor`**: Mencatat peran aktor persetujuan dokumen (`creator`, `reviewer`, `signer`).
- **`DocumentRecipient`**: Mencatat penerima naskah (`recipient_group`: `kepada` vs `tembusan`, `recipient_type`: `assignment` vs `manual`, nomor `sequence` urutan).
- **`DocumentInbox`**: Kotak masuk digital penerima dengan stempel baca (`read_at`).

### 8.3 Model Master Organisasi & Penugasan
- **`Karyawan`**: Data induk identitas personal pegawai PT Sang Hyang Seri.
- **`Jabatan`**: Struktur nama jabatan di lingkungan perusahaan.
- **`JabatanAssignment`**: Entitas penugasan aktif (menghubungkan pegawai ke jabatan dengan tipe definitif/plh/plt).
- **`LvJabatan`**: Level hierarki struktural korporasi (BOD, BOD-1, BOD-2, BOD-3, BOD-4).

---

### 8.4 Comprehensive Class Diagram (Mermaid)

![Class Diagram Arsitektur SIPADI](diagrams/09_class_diagram_model.svg)

```mermaid
classDiagram
    class Karyawan {
        +int id_karyawan
        +string nama_karyawan
        +string nik
        +string email
        +int status_id
        +assignments()
        +jabatan()
    }

    class Jabatan {
        +int id_jabatan
        +string nama_jabatan
        +int id_lvjabatan
        +int status_id
        +lvjabatan()
        +kodeJabatan()
    }

    class LvJabatan {
        +int id_lvjabatan
        +string nama_lvjabatan
        +int squence_lvjabatan
        +string kel_lvjabatan
    }

    class JabatanAssignment {
        +int id
        +int karyawan_id
        +int jabatan_id
        +int assignment_type_id
        +string status
        +date start_date
        +date end_date
        +karyawan()
        +jabatan()
        +displayJabatanLabel()
    }

    class SuratKeluar {
        +int id_surat_keluar
        +string nomor_surat
        +string format_surat
        +string status_surat
        +string perihal
        +text isi_surat
        +documentActors()
        +documentRecipients()
        +documentInboxes()
    }

    class Memo {
        +int id_memo
        +string nomor_memo
        +string status_memo
        +string perihal
        +text isi_memo
        +documentActors()
        +documentRecipients()
    }

    class DocumentActor {
        +int id
        +string document_type
        +int document_id
        +string actor_role
        +int sequence
        +int assignment_id
        +string status
        +text catatan
        +datetime tanggal_keputusan
        +assignment()
    }

    class DocumentRecipient {
        +int id
        +string document_type
        +int document_id
        +string recipient_group
        +string recipient_role
        +string recipient_type
        +int sequence
        +int assignment_id
        +string display_label
        +string manual_label
        +assignment()
    }

    class DocumentInbox {
        +int id
        +string document_type
        +int document_id
        +int recipient_id
        +int assignment_id
        +datetime read_at
        +assignment()
    }

    %% Relationships
    Karyawan "1" --> "*" JabatanAssignment : memiliki
    Jabatan "1" --> "*" JabatanAssignment : digunakan pada
    LvJabatan "1" --> "*" Jabatan : mengelompokkan
    
    SuratKeluar "1" --> "*" DocumentActor : memiliki aktor
    SuratKeluar "1" --> "*" DocumentRecipient : memiliki penerima
    SuratKeluar "1" --> "*" DocumentInbox : mendistribusikan ke
    
    Memo "1" --> "*" DocumentActor : memiliki aktor
    Memo "1" --> "*" DocumentRecipient : memiliki penerima

    JabatanAssignment "1" --> "*" DocumentActor : bertindak sebagai
    JabatanAssignment "1" --> "*" DocumentRecipient : dirujuk sebagai
    JabatanAssignment "1" --> "*" DocumentInbox : menerima di
```

---

> [!NOTE]
> Seluruh panduan alur, flowchart, dan class diagram dalam dokumen ini telah diselaraskan dengan tata kelola persuratan dinas resmi PT Sang Hyang Seri, menerapkan prinsip keamanan data **Zero Database Mutation**, dan menjamin integritas naskah dinas digital dari masa lalu hingga masa mendatang.
