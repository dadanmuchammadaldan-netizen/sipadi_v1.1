const fs = require('fs');

let code = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/render_unclipped_diagrams.cjs', 'utf8');

const newDiagrams = `,
    {
        name: '10_alur_aktivitas_aktor_sipadi',
        title: 'ALUR AKTIVITAS & PERAN AKTOR SISTEM SIPADI',
        code: \`flowchart TD
\${ENTERPRISE_FLOW_THEME}
    subgraph Aktor1 ["👤 1. USER BIASA (STAF / KONSEPTOR / STRUKTURAL)"]
        direction TB
        A1(["Mulai Sesi Login"]):::headerNode --> A2["Menu Rekam: Susun Draf Surat Keluar / Memo / Tugas"]:::actionNode
        A2 --> A3["Kotak Proses Draf: Pantau & Revisi bila Ada Catatan"]:::actionNode
        A3 --> A4["Kotak Masuk: Baca Surat / Memo Masuk & Tembusan (Unread → Read)"]:::actionNode
        A4 --> A5{"Perlu Disposisi ke Bawahan?"}:::gateNode
        A5 -- "Tidak (Mandiri)" --> A6["Selesaikan Tugas Sesuai Arahan"]:::successNode
        A5 -- "Ya (Punya Bawahan)" --> A7["Kirim Lembar Disposisi Berjenjang"]:::actionNode
        A6 --> A8["Menu Arsip: Cari & Unduh Berkas Sah Ber-QR Code"]:::finishNode
        A7 --> A8
    end

    subgraph Aktor2 ["👩‍💼 2. SEKRETARIS PENDAMPING (DIREKSI / PIMPINAN)"]
        direction TB
        B1(["Terima Surat Fisik / Eksternal"]):::headerNode --> B2["Pindai (Scan) Dokumen Fisik Menjadi Berkas PDF"]:::actionNode
        B2 --> B3["Rekam Surat Masuk: Input Metadata & Unggah PDF"]:::actionNode
        B3 --> B4["Sistem Auto-Detect Sekretaris via tb_hirarki"]:::warningNode
        B4 --> B5["Bantu Susun Draf & Agenda Atas Nama Pimpinan"]:::actionNode
        B5 --> B6["Pantau Lalu Lintas Disposisi Masuk/Keluar Pimpinan"]:::finishNode
    end

    subgraph Aktor3 ["⏱️ 3. PIC BACKDATE (PENGENDALI TANGGAL LAMPAU)"]
        direction TB
        C1(["Akses Modul Kuota Backdate"]):::headerNode --> C2["Alokasi Kuota Nomor: Surat Keluar, Memo & Surat Masuk"]:::actionNode
        C2 --> C3["Konseptor Memilih Opsi Tanggal Lampau"]:::gateNode
        C3 --> C4["Sistem Validasi & Potong Kuota Tersedia"]:::warningNode
        C4 --> C5["Audit Trail Otomatis di tb_history_kuota_backdate"]:::finishNode
    end

    subgraph Aktor4 ["⚙️ 4. SUPERADMIN (ADMINISTRASI MASTER SISTEM)"]
        direction TB
        D1(["Akses Panel Superadmin"]):::headerNode --> D2["Kelola Data Karyawan: Tambah Pegawai & Reset Akses"]:::actionNode
        D2 --> D3["Kelola Struktur Jabatan & Hirarki (tb_hirarki)"]:::actionNode
        D3 --> D4["Kelola Assignment Jabatan: Definitif / Plh / Plt"]:::warningNode
        D4 --> D5["Pengaturan Kop Surat, Template & Format Nomor"]:::actionNode
        D5 --> D6["Audit Trail Sistem & Validasi Pembatalan Dokumen"]:::finishNode
    end
\`
    },
    {
        name: '11_alur_penambahan_assignment_jabatan',
        title: 'ALUR PENAMBAHAN ASSIGNMENT JABATAN (DUAL-ENTRY PATH)',
        code: \`flowchart TD
\${ENTERPRISE_FLOW_THEME}
    subgraph Pintu1 ["🏛️ JALUR 1: MENU UTAMA ASSIGNMENT JABATAN (/superadmin/jabatan-assignment)"]
        direction TB
        J1_A["Buka Menu Assignment Jabatan"]:::headerNode --> J1_B["Klik Tombol '+ Tambah Assignment'"]:::actionNode
        J1_B --> J1_C["Pilih Pegawai dari Dropdown karyawan_id"]:::gateNode
    end

    subgraph Pintu2 ["👤 JALUR 2: CONTEXTUAL DARI DETAIL KARYAWAN (/superadmin/karyawan/{id})"]
        direction TB
        J2_A["Buka Detail Karyawan (show)"]:::headerNode --> J2_B["Buka Card 'Riwayat Assignment Jabatan'"]:::actionNode
        J2_B --> J2_C["Klik Tombol '+ Tambah Assignment'"]:::actionNode
        J2_C --> J2_D["Form Terbuka dengan Karyawan Terkunci Otomatis<br/>(return_context = show_karyawan)"]:::warningNode
    end

    subgraph Pintu3 ["✨ JALUR OTOMATIS: REGISTRASI KARYAWAN BARU"]
        direction TB
        J3_A["Input Data Karyawan Baru (/superadmin/karyawan/create)"]:::headerNode --> J3_B["Pilih Jabatan Awal Karyawan"]:::actionNode
        J3_B --> J3_C["Sistem Otomatis Generate Assignment Definitif Perdana"]:::successNode
    end

    subgraph FormProses ["📋 FORMULIR & PROSES VALIDASI ASSIGNMENT JABATAN"]
        direction TB
        J1_C --> FP1["Pilih Jabatan Target & Jenis Assignment (Definitif / Plh / Plt)"]:::actionNode
        J2_D --> FP1
        FP1 --> FP2["Atur Periode: Tanggal Mulai & Tanggal Selesai (Plh/Plt Terjadwal)"]:::actionNode
        FP2 --> FP3["Input Legalitas: Jenis SK, Nomor SK & Unggah Dokumen SK"]:::actionNode
        FP3 --> FP4["Simpan Data via JabatanAssignmentService"]:::gateNode
        FP4 --> FP5["Penyimpanan ke tb_jabatan_assignment & Generate Snapshot"]:::warningNode
        FP5 --> FP6(["Assignment Aktif: Tersedia di Sesi Pilihan Jabatan saat Login"]):::finishNode
    end

    J3_C -.-> FP6
\`
    },
    {
        name: '12_alur_rekam_surat_masuk_eksternal',
        title: 'ALUR PEREKAMAN SURAT MASUK EKSTERNAL & DISPOSISI',
        code: \`flowchart TD
\${ENTERPRISE_FLOW_THEME}
    subgraph Tahap1 ["📬 1. PENERIMAAN & PEMINDAIAN SURAT FISIK"]
        direction TB
        SM1(["Terima Surat Fisik / Email Eksternal<br/>(Kementerian / Vendor / Instansi Luar)"]):::headerNode --> SM2["Petugas Memindai (Scan) Berkas Fisik Menjadi PDF Digital"]:::actionNode
    end

    subgraph Tahap2 ["📝 2. PEREKAMAN METADATA (RekamSuratMasukController)"]
        direction TB
        SM2 --> SM3["Akses Menu Rekam > Surat Masuk"]:::actionNode
        SM3 --> SM4["Input Nomor Asli Surat Luar & Asal Instansi Pengirim"]:::actionNode
        SM4 --> SM5["Input Tanggal Surat Asli & Tanggal Diterima di Perusahaan"]:::actionNode
        SM5 --> SM6["Input Perihal, Sifat Surat & Unggah File PDF Hasil Scan"]:::actionNode
        SM6 --> SM7["Pilih Pejabat Tujuan Assignment (BOD / BOD-1 / Pimpinan)"]:::actionNode
        SM7 --> SM8["Sistem Auto-Detect Sekretaris Pendamping via tb_hirarki"]:::warningNode
    end

    subgraph Tahap3 ["🔢 3. PENOMORAN AGENDA & DISTRIBUSI SISTEM"]
        direction TB
        SM8 --> SM9{"Pilih Opsi Tanggal Masuk"}:::gateNode
        SM9 -- "Tanggal Mundur (Backdate)" --> SM10["Validasi Kuota & Catat ke tb_history_kuota_backdate"]:::warningNode
        SM9 -- "Tanggal Hari Ini (Otomatis)" --> SM11["Gunakan Tanggal Berjalan"]:::actionNode
        SM10 --> SM12["GenerateNomorAgendaSuratMasuk (Nomor Agenda Sah Terbit)"]:::actionNode
        SM11 --> SM12
        SM12 --> SM13["Dokumen Tersimpan ke tb_surat_masuk & Repositori Arsip"]:::successNode
        SM13 --> SM14["Notifikasi Masuk ke DocumentInbox Pimpinan & Sekretaris"]:::finishNode
    end

    subgraph Tahap4 ["🎯 4. KAJIAN & RANTAI DISPOSISI PIMPINAN"]
        direction TB
        SM14 --> SM15["Pimpinan / Sekretaris Buka Surat Masuk di Menu Surat Masuk"]:::actionNode
        SM15 --> SM16["Pimpinan Mengisi Lembar Disposisi: Urgensi, Instruksi & Target Bawahan"]:::actionNode
        SM16 --> SM17(["Instruksi Disposisi Terdistribusi ke Akun Bawahan untuk Ditindaklanjuti"]):::finishNode
    end
\`
    }\`;

code = code.replace(/(\s*DocInbox --> Disposisi\s*\`\s*\})(\s*\];)/, '$1' + newDiagrams + '$2');
fs.writeFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/render_unclipped_diagrams.cjs', code, 'utf8');
console.log('Appended 3 diagrams successfully!');
