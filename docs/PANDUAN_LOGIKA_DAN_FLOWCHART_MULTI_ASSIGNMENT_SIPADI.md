# Panduan Fondasi Logika & Alur Multi-Assignment Jabatan SIPADI
**PT Sang Hyang Seri (Persero)**

Dokumen ini merupakan panduan arsitektur sistem, logika bisnis, dan SOP alur operasional tata kelola naskah dinas elektronik (**SIPADI**) untuk menangani kasus pegawai yang memiliki **Multi-Assignment Jabatan** (misalnya: Pejabat Definitif merangkap Pelaksana Harian / Plh atau Pelaksana Tugas / Plt).

> [!IMPORTANT]
> **Prinsip Dasar Arsitektur: Zero Database Schema Changes**  
> Database telah dikunci dan tidak ada perubahan skema (tanpa `ALTER TABLE`, tanpa migrasi baru). Seluruh logika, konsistensi data, dan aturan hukum tata naskah dinas dibangun murni di atas lapisan aplikasi (*Application Layer*, *Service*, *Model Scope*, *Controller*, dan *Session Context*).

---

## Daftar Isi
1. [Pilar 1: Alur Login & Pemilihan Peran Aktif (Active Context Switcher)](#pilar-1-alur-login--pemilihan-peran-aktif)
2. [Pilar 2: Alur Persetujuan jika Kedua Jabatan Menjadi Pemeriksa (Dual Reviewer Chain)](#pilar-2-alur-persetujuan-jika-kedua-jabatan-menjadi-pemeriksa)
3. [Pilar 3: Alur Penanganan jika Kedua Jabatan Menjadi Penerima Surat (Kepada)](#pilar-3-alur-penanganan-jika-kedua-jabatan-menjadi-penerima-surat)
4. [Pilar 4: Alur Penerimaan dan Penerusan Disposisi Berbasis Jabatan](#pilar-4-alur-penerimaan-dan-penerusan-disposisi-berbasis-jabatan)
5. [Pilar 5: Alur Penerimaan Tembusan Naskah & Tembusan Disposisi](#pilar-5-alur-penerimaan-tembusan-naskah--tembusan-disposisi)
6. [Pilar 6: Alur Jabatan Plh Sebagai Penandatangan & Penomoran Naskah](#pilar-6-alur-jabatan-plh-sebagai-penandatangan--penomoran-naskah)
7. [Pilar 7: Harmonisasi Tampilan Cetak Dokumen PDF & QR Code](#pilar-7-harmonisasi-tampilan-cetak-dokumen-pdf--qr-code)
8. [Matriks Ringkasan Logika & Proteksi Error](#matriks-ringkasan-logika--proteksi-error)

---

## Pilar 1: Alur Login & Pemilihan Peran Aktif

### Konsep Bisnis
Di PT Sang Hyang Seri, setiap pegawai hanya memiliki **1 Akun Login (Single Identity)** berbasis NIK. Namun, seorang pegawai dapat memegang lebih dari 1 Surat Keputusan (SK) jabatan yang aktif bersamaan di tabel `tb_jabatan_assignment`:
* **Assignment 1:** Jabatan Definitif (misal: Direktur Utama).
* **Assignment 2:** Jabatan Tambahan (misal: Plh. Direktur Operasi & Komersial).

### Flowchart 1: Alur Login & Context Switcher
```mermaid
flowchart TD
    Start(["Pegawai Membuka Halaman Login"]) --> InputAuth["Input NIK & Password"]
    InputAuth --> CheckAuth{"Kredensial Valid?"}
    
    CheckAuth -- "Tidak" --> LoginFail["Tampilkan Pesan Error: Kredensial Salah"]
    CheckAuth -- "Ya" --> QueryAssignments["Cari Assignment Aktif di tb_jabatan_assignment<br/>(status = AKTIF)"]
    
    QueryAssignments --> CountAssignments{"Jumlah Assignment Aktif?"}
    
    CountAssignments -- "1 Assignment" --> AutoSet["Set current_assignment_id otomatis<br/>Sinkronkan jabatan_id & direktorat_id"]
    AutoSet --> ToDashboard["Masuk ke Dashboard Utama"]
    
    CountAssignments -- "> 1 Assignment (Multi)" --> ShowSelectView["Arahkan ke Halaman: pilih-assignment<br/>(auth.select-assignment)"]
    ShowSelectView --> UserPick["Pegawai Memilih Peran yang Ingin Diaktifkan:<br/>• Definitif ATAU<br/>• Plh / Plt"]
    UserPick --> SaveContext["Update session & tb_karyawan:<br/>current_assignment_id = ID Terpilih"]
    SaveContext --> ToDashboard
    
    ToDashboard --> SwitchRole["Fitur Switch Role di Navbar:<br/>Pegawai dapat berganti peran kapan saja<br/>tanpa perlu Logout"]
    SwitchRole --> ShowSelectView
```

### Aturan Teknis
1. **Penyimpanan Status Aktif:** `tb_karyawan.current_assignment_id` merekam assignment yang sedang aktif digunakan di sesi tersebut.
2. **Universal Access (Tidak Ada Surat yang Tertinggal):** Meskipun pegawai sedang aktif di profil Definitif, notifikasi lonceng dan badge angka di menu tetap dapat menampilkan indikator dokumen yang masuk untuk jabatan Plh, sehingga tidak terjadi keterlambatan tindak lanjut dinas.

---

## Pilar 2: Alur Persetujuan jika Kedua Jabatan Menjadi Pemeriksa

### Konsep Bisnis
Kasus khusus terjadi apabila suatu naskah (misal Memorandum Usulan Kerja Sama) membutuhkan persetujuan berjenjang:
* Jenjang 1: Pemeriksa Teknis (misal: General Manager / Kepala Divisi A)
* Jenjang 2: Pemeriksa Pimpinan (misal: Plh. Direktur B)
Dan kedua jabatan tersebut saat itu dipegang oleh orang yang sama.

### Legalitas & Kepatuhan Tata Naskah
Secara hukum korporasi BUMN, persetujuan melekat pada **Kewenangan Jabatan (Authority of Office)**, bukan subjek orang pribadi. Oleh sebab itu:
1. Naskah tetap harus melewati kedua pos pemeriksaan tersebut.
2. Di tabel `tb_memo_approval` dan `tb_document_actors`, tersimpan 2 rekaman persetujuan dengan nomor urut (`sequence`) yang berbeda.

### Flowchart 2: Alur Persetujuan Rantai Pemeriksa (Dual Reviewer)
```mermaid
sequenceDiagram
    autonumber
    actor Pembuat as Konseptor / Pembuat
    participant System as SIPADI System
    actor Pejabat as Pegawai (Multi-Assignment)
    actor Penandatangan as Penandatangan Akhir

    Pembuat->>System: Submit Naskah (Pemeriksa 1: Jabatan A, Pemeriksa 2: Plh Jabatan B)
    System->>System: Catat Rantai Persetujuan di tb_memo_approval<br/>(Seq 1 = Jabatan A, Seq 2 = Jabatan B)
    
    Note over System,Pejabat: Tahap 1: Dokumen di Meja Pemeriksa 1
    System->>Pejabat: Notifikasi: Menunggu Paraf (Kapasitas Jabatan A)
    Pejabat->>System: Periksa & Berikan Catatan/Paraf Tahap 1
    System->>System: Tandai Seq 1 = APPROVED (timestamp & assignment_id A)
    
    Note over System,Pejabat: Tahap 2: Dokumen Berpindah ke Meja Pemeriksa 2
    System->>System: Evaluasi: Seq 2 memerlukan persetujuan Jabatan B (Plh)
    System->>Pejabat: Notifikasi: Menunggu Paraf (Kapasitas Plh Jabatan B)
    Pejabat->>System: Periksa & Berikan Paraf Tahap 2 (Kapasitas Plh)
    System->>System: Tandai Seq 2 = APPROVED (timestamp & assignment_id B)
    
    Note over System,Penandatangan: Tahap 3: Finalisasi Naskah
    System->>Penandatangan: Teruskan ke Penandatangan Akhir untuk TTE / QR
```

### Logika Aplikasi
* Saat pegawai membuka dokumen di Kotakproses, sistem menampilkan *badge*:  
  `"Menindaklanjuti naskah sebagai: [Nama Jabatan Sesuai Rantai Urutan]"`.
* Dengan cara ini, jejak audit (audit trail) pada lembar riwayat persetujuan tercatat lengkap dan memenuhi syarat audit SPI (Satuan Pengawasan Intern) dan BPKP.

---

## Pilar 3: Alur Penanganan jika Kedua Jabatan Menjadi Penerima Surat

### Konsep Bisnis
Suatu naskah edaran atau undangan rapat ditujukan kepada beberapa pejabat sekaligus, di antaranya Jabatan Definitif dan Jabatan Plh yang dipegang oleh pegawai yang sama.

### Tantangan Database Tanpa Migrasi
* Tabel legacy `tb_penerima_surat_keluar` dan `tb_memo_penerima` memiliki indeks unik `(document_id, id_karyawan)`. Jika sistem mencoba meng-insert dua baris untuk `id_karyawan` yang sama, MySQL akan melempar error `SQL 1062 Duplicate entry`.
* Fondasi Enterprise `tb_document_recipients` memiliki indeks berbasis `(document_type, document_id, recipient_group, sequence)` sehingga aman menerima banyak jabatan untuk 1 orang.

### Flowchart 3: Alur Penerimaan Dokumen (Dual Kepada)
```mermaid
flowchart TD
    Konseptor["Konseptor Memilih Penerima:<br/>1. Jabatan Definitif (Pegawai X)<br/>2. Jabatan Plh (Pegawai X)"] --> SubmitRekam["Submit Rekam Dokumen"]
    
    SubmitRekam --> SplitProcess{"Proses Penyimpanan Dual-Storage"}
    
    SplitProcess --> EnterpriseStore["1. Simpan ke tb_document_recipients (SSOT):<br/>• Row 1: assignment_id Definitif (Seq 1)<br/>• Row 2: assignment_id Plh (Seq 2)<br/>(Keduanya tersimpan lengkap tanpa konflik)"]
    
    SplitProcess --> LegacyStore["2. Simpan ke Tabel Relasi Legacy:<br/>Cek duplikasi karyawan_id via PHP Array"]
    
    LegacyStore --> CheckDup{"Apakah id_karyawan<br/>sudah pernah disimpan?"}
    CheckDup -- "Belum" --> InsertLegacy["Insert baris pertama<br/>dengan assignment_id terkait"]
    CheckDup -- "Sudah Ada" --> SkipLegacy["Lewati insert legacy kedua<br/>(Mencegah SQL 1062 Duplicate Key)"]
    
    EnterpriseStore --> InboxView["Pegawai X Membuka Kotak Masuk"]
    SkipLegacy --> InboxView
    
    InboxView --> RenderHeader["Tampilan Naskah & Lembar Cetak:<br/>Membaca dari tb_document_recipients<br/>Menampilkan KEDUA nama jabatan secara utuh!"]
```

---

## Pilar 4: Alur Penerimaan dan Penerusan Disposisi Berbasis Jabatan

### Konsep Bisnis
Disposisi adalah instruksi hierarkis dari atasan kepada bawahan:
* Direktur Utama dapat mendisposisikan surat ke "Plh. Direktur Operasi & Komersial".
* Pejabat penerima disposisi kemudian harus meneruskan (*forward*) disposisi tersebut ke jajaran struktural di bawah direktorat tersebut (misal: VP Produksi, VP Pemasaran).

### Flowchart 4: Alur Disposisi Multi-Jabatan
```mermaid
flowchart TD
    Atasan["Atasan Membuka Surat Masuk"] --> CreateDisposisi["Buat Lembar Disposisi Baru"]
    CreateDisposisi --> SelectTarget["Pilih Target Jabatan Disposisi:<br/>Contoh: Plh. Direktur Operasi & Komersial"]
    SelectTarget --> SaveDisposisi["Simpan ke tb_disposisi_detail / tb_memo_disposisi_detail:<br/>Mencatat id_karyawan & target_assignment_id"]
    
    SaveDisposisi --> NotifPenerima["Notifikasi Masuk ke Pegawai Penerima"]
    NotifPenerima --> BukaDisposisi["Pegawai Membuka Lembar Disposisi"]
    
    BukaDisposisi --> DetectContext{"Cek Konteks Jabatan Disposisi"}
    DetectContext -- "Ditujukan ke Jabatan Plh" --> LoadBawahanPlh["Load Hierarki Bawahan Berdasarkan Direktorat Plh:<br/>• VP Produksi<br/>• VP Pemasaran<br/>• Manager Terkait"]
    DetectContext -- "Ditujukan ke Jabatan Definitif" --> LoadBawahanDef["Load Hierarki Bawahan Berdasarkan Divisi Definitif"]
    
    LoadBawahanPlh --> TeruskanDisposisi["Pegawai Menuliskan Instruksi &<br/>Meneruskan Disposisi ke Bawahan yang Tepat"]
    LoadBawahanDef --> TeruskanDisposisi
    TeruskanDisposisi --> SelesaiDisposisi(["Disposisi Berhasil Diteruskan Sesuai Jalur Komando"])
```

### Logika Kunci
Penentuan daftar bawahan (*subordinates query*) tidak lagi hanya mengambil `Auth::user()->jabatan_id`, melainkan mengambil struktur bawahan dari `target_assignment_id` pada lembar disposisi. Hal ini mencegah disposisi operasional pabrik terkirim ke bawahan divisi hukum/keuangan.

---

## Pilar 5: Alur Penerimaan Tembusan Naskah & Tembusan Disposisi

### Konsep Bisnis
Tembusan berfungsi sebagai tembusan informasi (*carbon copy / CC*) tanpa kewajiban eksekusi langsung:
1. **Tembusan Naskah Induk:** Tertulis di bagian bawah naskah surat/memo.
2. **Tembusan Lembar Disposisi:** Diberikan kepada pihak yang perlu mengetahui arahan tindak lanjut atasan.

### Flowchart 5: Hak Akses & Visibilitas Tembusan
```mermaid
flowchart LR
    DokumenTerbit["Dokumen Diterbitkan / Selesai"] --> CheckTembusan["Sistem Mengevaluasi Daftar Tembusan di tb_document_recipients"]
    
    CheckTembusan --> MatchAssignment{"Apakah assignment_id tembusan<br/>dimiliki oleh Pegawai?"}
    
    MatchAssignment -- "Ya (Sebagai Definitif)" --> AksesDef["Buka Hak Baca di Kotak Tembusan<br/>(Kategori: Jabatan Definitif)"]
    MatchAssignment -- "Ya (Sebagai Plh)" --> AksesPlh["Buka Hak Baca di Kotak Tembusan<br/>(Kategori: Jabatan Plh)"]
    
    AksesDef --> SekretarisCheck{"Cek Akses Sekretaris"}
    AksesPlh --> SekretarisCheck
    
    SekretarisCheck -- "Role Sekretaris Terdaftar" --> AksesSekretaris["Sekretaris Direktorat/Divisi terkait<br/>bisa membaca naskah tembusan atas nama pimpinan"]
    SekretarisCheck -- "Bukan Sekretaris" --> PejabatOnly["Hanya dapat dibaca oleh Pejabat bersangkutan"]
```

---

## Pilar 6: Alur Jabatan Plh Sebagai Penandatangan & Penomoran Naskah

### Konsep Bisnis
Ketika seorang pejabat bertindak sebagai **Penandatangan** atas nama jabatan Plh (misalnya menandatangani Surat Keluar Eksternal atau Memorandum Kebijakan Operasional):
1. **Penomoran Naskah:** Nomor surat menggunakan kode unit kerja yang dipimpinnya sebagai Plh (bukan unit definitif asalnya).
2. **Nomenklatur Tanda Tangan:** Tercantum klausul `"Plh. [Nama Jabatan]"`.
3. **Validitas QR Code:** Verifikasi digital mengonfirmasi legalitas penandatanganan berdasarkan SK penugasan Plh.

### Flowchart 6: Penandatanganan & Penomoran Naskah oleh Plh
```mermaid
flowchart TD
    DrafFinal["Draf Telah Disetujui Semua Pemeriksa"] --> BukaSign["Penandatangan Membuka Kotakproses Tanda Tangan"]
    
    BukaSign --> IdentifySignerRole["Sistem Mengidentifikasi Assignment Penandatangan:<br/>Misal: assignment_id = 929 (Plh. Direktur Operasi)"]
    
    IdentifySignerRole --> GenerateNomor["Penerbitan Nomor Dokumen Resmi:<br/>• Ambil Kode Unit Organisasi Plh (Contoh: ORG.20)<br/>• Format: [Urut]/[Jenis]/ORG.20/[KodeArsip]/[Bulan]/[Tahun]"]
    
    GenerateNomor --> GenerateQR["Penerbitan Tanda Tangan Digital (QR Code):<br/>• Metadata QR memuat: NIK, Nama, dan Jabatan Plh yang sah<br/>• Link Verifikasi publik SIPADI"]
    
    GenerateQR --> LockDoc["Kunci Naskah (Status: SELESAI)<br/>Simpan ke tb_surat_keluar_file / tb_memo_file"]
    LockDoc --> BroadcastDoc(["Distribusikan Dokumen ke Penerima & Tembusan"])
```

---

## Pilar 7: Harmonisasi Tampilan Cetak Dokumen PDF & QR Code

### Konsep Bisnis
Pada lembar fisik cetak PDF yang digenerate oleh DomPDF:
* Jika seseorang menerima naskah dalam kapasitas Plh, teks cetak harus menampilkan gelar Plh secara terhormat dan formal.
* Jika seseorang menandatangani sebagai Plh, tata letak blok tanda tangan harus memuat frasa Plh dan nama lengkap pejabat.

### Flowchart 7: Logika Perenderan Template Cetak PDF
```mermaid
flowchart TD
    ReqPrint["Permintaan Cetak PDF Dokumen"] --> LoadData["Eager Loading Lengkap:<br/>• documentRecipients.assignment.jabatan<br/>• documentRecipients.assignment.assignmentType<br/>• penandatanganAssignment.jabatan<br/>• penandatanganAssignment.assignmentType"]
    
    LoadData --> RenderKepada["Render Bagian KEPADA (Penerima):<br/>Iterasi documentRecipients grup 'kepada'<br/>Jika ada type 'Plh' -> Cetak 'Plh. [Nama Jabatan]'"]
    
    RenderKepada --> RenderIsi["Render Isi Naskah & Lampiran"]
    
    RenderIsi --> RenderSigner["Render Blok Penandatangan:"]
    RenderSigner --> CheckSignerType{"Apakah Penandatangan Plh/Plt?"}
    
    CheckSignerType -- "Ya" --> PrintPlhSign["Tulis: 'Plh. ' . nama_jabatan<br/>Cetak QR Code Verifikasi Khusus Plh<br/>Nama Lengkap Pejabat & NIK"]
    CheckSignerType -- "Tidak (Definitif)" --> PrintDefSign["Tulis: nama_jabatan definitif<br/>Cetak QR Code Verifikasi Definitif<br/>Nama Lengkap Pejabat & NIK"]
    
    PrintPlhSign --> RenderTembusan["Render Bagian TEMBUSAN:"]
    PrintDefSign --> RenderTembusan
    
    RenderTembusan --> DeduplicateVisual["Deduplikasi Tampilan Visual:<br/>Cetak nama jabatan unik tanpa baris kosong"]
    RenderTembusan --> StreamPdf(["Kirim Output PDF ke Browser / Download"])
```

---

## Matriks Ringkasan Logika & Proteksi Error

| Area Fungsional | Potensi Kendala Lama | Logika Solusi Baru (Tanpa Ubah DB) | Status Keamanan |
| :--- | :--- | :--- | :---: |
| **Login & Sesi** | Akun terkunci hanya di 1 jabatan awal | Fitur `AssignmentSelectionController` & context switcher navbar | 100% Aman |
| **Pemeriksa Rantai** | Verifikasi dianggap selesai di orang yang sama | Tetap memerlukan persetujuan berurutan sesuai nomor *sequence* jabatan | 100% Akuntabel |
| **Penerima (Kepada)** | SQL 1062 Duplicate Entry pada tabel legacy | Simpan kedua jabatan di `tb_document_recipients`, deduplikasi insert di tabel relasi legacy | 100% Bebas Error |
| **Penerima Tembusan** | Tembusan kedua gagal tersimpan | Pola dual-storage: kedua assignment tersimpan di SSOT, tampilan cetak lengkap | 100% Terverifikasi |
| **Penerima Disposisi** | Bawahan yang muncul salah divisi | Query bawahan bersumber dari `target_assignment_id` lembar disposisi | 100% Presisi |
| **Penandatangan Plh** | Nomor surat menggunakan kode unit asal | Resolver nomor membaca kode unit dari jabatan penandatangan aktif (Plh) | 100% Sah Tata Naskah |
| **Cetak Naskah (PDF)** | Tertukar nama jabatan atau QR tidak muncul | Eager load `assignment.jabatan` dan `assignmentType` pada template Blade PDF | 100% Standar BUMN |

