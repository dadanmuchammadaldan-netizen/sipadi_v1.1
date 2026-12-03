const http = require('http');
const { exec } = require('child_process');
const fs = require('fs');
const path = require('path');

const targetDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const diagramsDir = path.join(targetDir, 'diagrams');
const pdfPath = path.join(targetDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf');
const htmlPath = path.join(targetDir, 'printable_enterprise.html');
const mdPath = path.join(targetDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');
const readmePath = path.join(targetDir, 'README.md');

if (!fs.existsSync(diagramsDir)) {
    fs.mkdirSync(diagramsDir, { recursive: true });
}

// Global Enterprise Styling Header to inject into flowcharts
const ENTERPRISE_FLOW_THEME = `
    classDef headerNode fill:#0f172a,stroke:#1e293b,stroke-width:2px,color:#ffffff,font-weight:700
    classDef gateNode fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f,font-weight:600
    classDef actionNode fill:#f0f9ff,stroke:#0284c7,stroke-width:1.5px,color:#0c4a6e,font-weight:600
    classDef successNode fill:#f0fdf4,stroke:#059669,stroke-width:1.5px,color:#065f46,font-weight:600
    classDef warningNode fill:#fffbeb,stroke:#b45309,stroke-width:1.5px,color:#92400e,font-weight:600
    classDef dangerNode fill:#fef2f2,stroke:#dc2626,stroke-width:1.5px,color:#991b1b,font-weight:600
    classDef finishNode fill:#1e3a8a,stroke:#1e40af,stroke-width:2px,color:#ffffff,font-weight:700
`;

const diagramsData = [
    {
        name: '01_peta_global_alur_sipadi',
        title: 'PETA GLOBAL ARSITEKTUR ALUR SISTEM SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Layer1 ["🔐 LAYER 1: AUTENTIKASI DAN MULTI-ASSIGNMENT JABATAN"]
        direction TB
        Start(["Pengguna Masuk / Login SIPADI"]):::headerNode --> MultiCheck{"Memiliki > 1<br/>Assignment Aktif?"}:::gateNode
        MultiCheck -- "Ya (Multi-Jabatan)" --> SwitchRole["Pilih Sesi Jabatan Aktif<br/>(Session: active_role & unit_kerja_id)"]:::actionNode
        MultiCheck -- "Tidak (Tunggal)" --> SingleRole["Gunakan Assignment Default"]:::actionNode
        SwitchRole --> ReadySession["Sesi Jabatan Terverifikasi"]:::successNode
        SingleRole --> ReadySession
    end

    subgraph Layer2 ["🏛️ LAYER 2: WORKSPACE UTAMA DAN DISTRIBUSI MODUL"]
        direction TB
        ReadySession ==> Dashboard["Dashboard Utama SIPADI"]:::headerNode

        subgraph ColLeft ["Pilar 1: Siklus Pembuatan dan Pengesahan"]
            direction TB
            ModulRekam["📝 <b>1. MODUL REKAM</b><br/>Penyusunan Draf Memo / Surat / Tugas"]:::actionNode
            ModulKotakProses["🔄 <b>2. MODUL KOTAK PROSES</b><br/>Review Berjenjang, Koreksi dan TTE Sah"]:::actionNode
            ModulRekam -->|Pengajuan Naskah| ModulKotakProses
        end

        subgraph ColRight ["Pilar 2: Siklus Distribusi dan Retensi"]
            direction TB
            AutoDist["⚡ <b>Distribusi Otomatis Sistem</b><br/>Stamping Inbox Penerima & Tembusan"]:::actionNode
            ModulKotakMasuk["📥 <b>3. KOTAK MASUK & DISPOSISI</b><br/>Penerimaan Naskah & Disposisi Bertingkat"]:::actionNode
            ModulArsip["📂 <b>4. MODUL ARSIP DIGITAL</b><br/>Penyimpanan Sentral & Audit Trail"]:::successNode
            AutoDist --> ModulKotakMasuk
            AutoDist --> ModulArsip
        end

        ModulKotakProses -->|TTE Sah Diterbitkan| AutoDist
    end

    subgraph Layer3 ["🛑 LAYER 3: TATA KELOLA PEMBATALAN (VOID)"]
        direction TB
        ModulBatal["🚫 <b>5. MODUL PEMBATALAN DOKUMEN</b><br/>Pembatalan Resmi Draf / Naskah Sah Terbit"]:::dangerNode
        DoneEnd(["Arsip Permanen / Dokumen Void"]):::finishNode
    end

    ModulKotakProses -.->|Batal Draf / Tolak| ModulBatal
    ModulArsip -.->|Permohonan Batal Sah| ModulBatal
    ModulArsip --> DoneEnd
    ModulBatal --> DoneEnd
`
    },
    {
        name: '02_resolusi_data_era_dokumen',
        title: 'RESOLUSI DATA ERA DOKUMEN (DUAL-ENGINE READ ADAPTER)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Ingestion ["📥 TAHAP 1: PERMINTAAN BACA DOKUMEN"]
        direction TB
        ReqRead(["Permintaan Akses Dokumen<br/>(Detail Web / Cetak PDF / Arsip)"]):::headerNode --> CheckDocRec{"Apakah Memiliki Rekaman di<br/>tb_document_recipients?"}:::gateNode
    end

    subgraph AdapterEngine ["⚖️ TAHAP 2: DUAL-ENGINE RESOLUTION ADAPTER"]
        direction TB
        
        subgraph ModernEngine ["🟢 JALUR UTAMA: 100% ASSIGNMENT (SSOT MODERN)"]
            direction TB
            M1["Baca Master tb_document_recipients:<br/>• Kepada: type = TO (Urutan sequence)<br/>• Tembusan: type = CC (Jabatan Only, Tanpa Nama)"]:::successNode
            M2["Baca Master tb_document_actors:<br/>• Pemeriksa & Penandatangan definitif"]:::successNode
            M1 --> M2
        end

        subgraph LegacyEngine ["🟡 JALUR WARISAN: FALLBACK READ ADAPTER (DATA HISTORIS)"]
            direction TB
            L1{"Cek Relasi Tabel Legacy Dokumen"}:::gateNode
            L2["Fallback Relasional Historis:<br/>Baca tb_penerima_surat_keluar / tb_tembusan_suratkeluar"]:::warningNode
            L3["Fallback Parsing Teks Bebas:<br/>Parse multiline tb_surat_keluar.tujuan_surat"]:::warningNode
            L1 -- "Ada Relasi" --> L2
            L1 -- "Hanya Teks" --> L3
        end

        CheckDocRec -- "Ya (Dokumen Era Baru / Transisi)" --> ModernEngine
        CheckDocRec -- "Tidak (Dokumen Era Lama)" --> LegacyEngine
    end

    subgraph OutputStage ["📄 TAHAP 3: KONSOLIDASI OUTPUT AMAN"]
        direction TB
        UnifiedPayload["Standarisasi Payload Canonical:<br/>Format Jabatan, Urutan & Hak Akses Sesuai Era"]:::actionNode
        OutputDoc(["Render Halaman Web / Stream Cetak PDF Sah"]):::finishNode
        ModernEngine --> UnifiedPayload
        LegacyEngine --> UnifiedPayload
        UnifiedPayload --> OutputDoc
    end
`
    },
    {
        name: '03_modul_rekam_activity',
        title: 'ACTIVITY DIAGRAM MODUL REKAM (PENYUSUNAN NASKAH)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph ActInit ["1. INISIASI & KONTEKS KONSEPTOR"]
        direction TB
        A1([Buka Menu Rekam: Memo / Surat / Tugas]):::headerNode --> A2["Sistem Muat Konteks Konseptor:<br/>Identitas Unit Kerja dari Active Assignment"]:::actionNode
    end

    subgraph ActMeta ["2. METADATA & KLASIFIKASI ARSIP"]
        direction TB
        B1["Input Metadata Naskah:<br/>Kode Arsip, Tingkat Sifat, Perihal, Tanggal"]:::actionNode
    end

    subgraph ActRecipient ["3. PENENTUAN PENERIMA & TEMBUSAN (SSOT)"]
        direction TB
        C1["Pilih Tujuan 'Kepada':<br/>Dropdown Jabatan Assignment / Custom Eksternal"]:::actionNode
        C2["Pilih 'Tembusan':<br/><b>HANYA Jabatan Assignment</b> (Tanpa Nama Personel)"]:::actionNode
        C1 --> C2
    end

    subgraph ActWorkflow ["4. TATA KELOLA REVIEW & SIGNER"]
        direction TB
        D1["Tentukan Urutan Pemeriksa (Reviewer Chain):<br/>Daftar Pejabat Bertingkat (BOD-1, BOD-2, dst.)"]:::actionNode
        D2["Pilih Pejabat Penandatangan (Signer):<br/>Validasi Kode Jabatan & Status Aktif"]:::actionNode
        D1 --> D2
    end

    subgraph ActContent ["5. KONTEN & SUBMISSION GATE"]
        direction TB
        E1["Tulis Naskah (Rich Editor) & Unggah Lampiran"]:::actionNode
        E2{"Pilih Aksi Simpan"}:::gateNode
        E1 --> E2
        E2 -- "Simpan Draf" --> SaveDraft["Status: DRAFT<br/>(Kotak Proses Draf Konseptor)"]:::warningNode
        E2 -- "Kirim Persetujuan" --> SubmitReview["Status: MENUNGGU_PERSETUJUAN<br/>(Masuk Kotak Proses Pemeriksa-1)"]:::successNode
    end

    A2 --> B1
    B1 --> C1
    C2 --> D1
    D2 --> E1
    SaveDraft --> EndAct([Selesai Perekaman Naskah]):::finishNode
    SubmitReview --> EndAct
`
    },
    {
        name: '04_kotak_proses_sequence',
        title: 'SEQUENCE DIAGRAM KOTAK PROSES (KOREKSI, APPROVAL & TTE)',
        code: `sequenceDiagram
    autonumber
    actor K as Konseptor (Pembuat)
    actor P as Pemeriksa (Reviewer)
    actor S as Penandatangan (Signer)
    participant C as KotakProses Controller
    participant DB as SIPADI Database
    participant PDF as PDF & QR Generator

    K->>C: Kirim Naskah (submitAction = kirim)
    activate C
    C->>DB: Set status_surat = 'MENUNGGU_PERSETUJUAN'
    C->>DB: Set Pemeriksa 1 status = 'PENDING'
    C-->>P: Notifikasi Review Masuk
    deactivate C

    Note over P,C: Tahap Pemeriksaan & Koreksi Berjenjang
    activate P
    P->>C: Buka Detail & Beri Catatan Review
    alt Naskah Perlu Revisi
        P->>C: Kembalikan Naskah (Tolak/Revisi)
        C->>DB: Update status_surat = 'REVISI'
        C-->>K: Notifikasi Draf Dikembalikan (Perbaiki)
    else Naskah Disetujui
        P->>C: Setujui Naskah (Approve)
        C->>DB: Set Pemeriksa 1 status = 'APPROVED'
        Note over C,DB: Jika ada Pemeriksa 2, teruskan ke Pemeriksa 2
        C->>DB: Update status_surat = 'MENUNGGU_TTD'
        C-->>S: Notifikasi Naskah Siap Ditandatangani
    end
    deactivate P

    Note over S,C: Tahap Pengesahan & Tanda Tangan Elektronik
    activate S
    S->>C: Setujui & Tanda Tangani (TTE)
    activate C
    C->>DB: Validasi Kode Jabatan & Status Aktif Penandatangan
    C->>PDF: Generate QR Code TTE & Stamping Nomor Sah Definitif
    PDF-->>C: Berkas PDF Sah Terbit
    C->>DB: Set status_surat = 'SELESAI', Simpan Snapshot Nomor
    C->>DB: Trigger Otomatis Distribusi ke tb_document_inbox
    C-->>K: Notifikasi Dokumen Selesai Diterbitkan
    C-->>S: Konfirmasi Berhasil Ditandatangani
    deactivate C
    deactivate S
`
    },
    {
        name: '05_rantai_disposisi_flowchart',
        title: 'FLOWCHART SISTEM RANTAI DISPOSISI ELEKTRONIK',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph DispStage1 ["📥 TAHAP 1: DISTRIBUSI & INTAKE DOKUMEN"]
        direction TB
        DocFinal(["Dokumen Terbit Sah (SELESAI)"]):::headerNode --> AutoDisp["Distribusi Otomatis Berdasarkan DocumentRecipient"]:::actionNode
        AutoDisp --> InboxCC["Kotak Tembusan:<br/>Akses Read-Only (Informasi)"]:::warningNode
        AutoDisp --> InboxTO["Kotak Masuk (Penerima Utama):<br/>Status: Belum Dibaca (Unread)"]:::actionNode
    end

    subgraph DispStage2 ["🔍 TAHAP 2: KAJIAN & KEPUTUSAN PENERIMA"]
        direction TB
        InboxTO --> ReadDoc["Penerima Membuka & Mengkaji Dokumen<br/>(Status Berubah: Sudah Dibaca)"]:::actionNode
        ReadDoc --> NeedDisp{"Apakah Perlu Disposisi Lanjutan?"}:::gateNode
        NeedDisp -- "Tidak (Mandiri)" --> SelfAction["Tindak Lanjut Mandiri Sesuai Wewenang"]:::successNode
    end

    subgraph DispStage3 ["📋 TAHAP 3: ORKESTRASI LEMBAR DISPOSISI BERJENJANG"]
        direction TB
        NeedDisp -- "Ya (Disposisi)" --> CreateDisp["Buka Form Lembar Disposisi Elektronik:<br/>• Pilih Urgensi (Biasa / Penting / Segera)<br/>• Tulis Instruksi Tindakan & Catatan Khusus<br/>• Pilih Target Jabatan Bawahan"]:::actionNode
        CreateDisp --> SendDisp["Kirim Disposisi (parent_id_disposisi tersimpan)"]:::actionNode
        SendDisp --> SubInbox["Masuk ke Kotak Masuk Bawahan (Hierarki N+1)"]:::actionNode
        SubInbox --> SubReview{"Bawahan Meneruskan atau Eksekusi?"}:::gateNode
        SubReview -- "Disposisikan Lagi" --> CreateDisp
        SubReview -- "Eksekusi Teknis" --> DoWork["Laksanakan Tugas & Unggah Laporan Bukti"]:::successNode
    end

    subgraph DispStage4 ["🏁 TAHAP 4: STATUS PENYELESAIAN & LAPORAN BALIK"]
        direction TB
        CloseDisp["Update Status Disposisi: SELESAI"]:::successNode
        Feedback["Notifikasi & Laporan Hasil Otomatis Tersambung ke Atasan"]:::finishNode
        SelfAction --> CloseDisp
        DoWork --> CloseDisp
        CloseDisp --> Feedback
    end
`
    },
    {
        name: '06_modul_arsip_flowchart',
        title: 'FLOWCHART MODUL ARSIP DIGITAL & PENGAMBILAN DOKUMEN',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph ArchStage1 ["📂 TAHAP 1: AKSES MENU ARSIP DIGITAL"]
        direction TB
        OpenArch(["Pengguna Membuka Menu Arsip"]):::headerNode --> TabSelect["Pilih Kategori: Arsip Memo / Surat Keluar / Surat Tugas"]:::actionNode
        TabSelect --> AuthGate{"Evaluasi Hak Akses Akun"}:::gateNode
    end

    subgraph ArchStage2 ["🛡️ TAHAP 2: ATURAN VISIBILITAS ARSIP"]
        direction TB
        AuthGate -- "Pegawai / Staf Unit" --> ScopeUnit["Scope Terbatas:<br/>Arsip Terkait Unit Pengguna Saja"]:::actionNode
        AuthGate -- "Direksi / Corsec / Admin" --> ScopeAll["Scope Korporat Penuh:<br/>Seluruh Arsip Digital Perusahaan"]:::successNode
    end

    subgraph ArchStage3 ["🔍 TAHAP 3: PENELUSURAN DOKUMEN & FILTER"]
        direction TB
        FilterCriteria["Mesin Pencarian Arsip SIPADI:<br/>• Kata Kunci Nomor / Perihal / Pengirim<br/>• Filter Rentang Tanggal Dokumen<br/>• Klasifikasi Kode Arsip (HKP, KU, SDM, dll)"]:::actionNode
        ScopeUnit --> FilterCriteria
        ScopeAll --> FilterCriteria
        FilterCriteria --> ResultList["Tampilkan Daftar Hasil Pencarian"]:::actionNode
    end

    subgraph ArchStage4 ["📄 TAHAP 4: AKSI OUTPUT DOKUMEN RESMI"]
        direction TB
        ResultList --> ActionChoice{"Pilih Aksi Pengguna"}:::gateNode
        ActionChoice -- "Pratinjau Web" --> ViewWeb["Buka Pratinjau Detail & Riwayat Dokumen"]:::actionNode
        ActionChoice -- "Unduh PDF Sah" --> DownloadPDF["Download Berkas PDF Asli Ber-QR Code TTE"]:::successNode
        ActionChoice -- "Ekspor Rekap" --> ExportExcel["Download Rekapitulasi Data Arsip Excel"]:::actionNode
    end
`
    },
    {
        name: '07_siklus_status_dokumen',
        title: 'STATE DIAGRAM SIKLUS HIDUP STATUS DOKUMEN SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph LifecycleCore ["Siklus Hidup Status Naskah Dinas SIPADI"]
        direction TB
        InitState(["(*) Perekaman Awal"]):::headerNode --> S_DRAFT["📄 <b>DRAFT</b><br/>Tahap Konsep Awal Konseptor"]:::actionNode
        
        S_DRAFT -->|Kirim Naskah| S_REVIEW["🔍 <b>MENUNGGU_PERSETUJUAN</b><br/>Antrean Review Pemeriksa"]:::warningNode
        S_REVIEW -->|Catatan Koreksi| S_REVISI["✏️ <b>REVISI</b><br/>Perbaikan oleh Konseptor"]:::actionNode
        S_REVISI -->|Ajukan Ulang| S_REVIEW

        S_REVIEW -->|Disetujui Seluruh Pemeriksa| S_WAIT_TTD["✍️ <b>MENUNGGU_TTD</b><br/>Antrean TTE Penandatangan"]:::actionNode
        S_WAIT_TTD -->|Tolak / Koreksi Signer| S_REVISI

        S_WAIT_TTD -->|TTE Sah Berhasil Diterbitkan| S_SELESAI["🟢 <b>SELESAI (TERBIT SAH)</b><br/>Nomor Definitif & QR Code Aktif"]:::successNode
        
        S_SELESAI --> S_ARSIP["📂 <b>ARSIP DIGITAL PERMANEN</b><br/>Tersimpan di Repositori & Terdisposisi"]:::finishNode
    end

    subgraph CancellationPath ["Jalur Pembatalan Resmi"]
        direction TB
        S_DRAFT -.->|Batalkan Draf| S_BATAL["🚫 <b>BATAL (VOID)</b><br/>Dokumen Dicabut & Terkunci"]:::dangerNode
        S_REVISI -.->|Batalkan Naskah| S_BATAL
        S_SELESAI ==>|Pembatalan Sah Berita Acara| S_BATAL
    end
`
    },
    {
        name: '08_pembatalan_dokumen_flowchart',
        title: 'FLOWCHART SISTEM PEMBATALAN DOKUMEN (VOID & ROLLBACK)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Layer1 ["🔐 TAHAP 1: VALIDASI & OTORISASI PEMBATALAN"]
        direction TB
        StartCancel(["Permohonan Pembatalan Dokumen"]):::headerNode --> CheckStatus{"Status Dokumen<br/>Saat Ini?"}:::gateNode
        CheckStatus -- "Draf / Dalam Koreksi" --> DirectDraft["Pembatalan Draf Langsung<br/>(Dibatalkan Konseptor)"]:::actionNode
        CheckStatus -- "Dokumen Sah (SELESAI)" --> CheckAuth{"Verifikasi Kewenangan Akun:<br/>Konseptor / Signer / Admin?"}:::gateNode
        CheckAuth -- "Tidak Berhak" --> DenyCancel["❌ Ditolak: Akses Ditolak"]:::dangerNode
        CheckAuth -- "Berwenang Sah" --> FormReason["📝 Form Berita Acara Pembatalan<br/>(Wajib Mengisi Alasan Resmi)"]:::actionNode
    end

    subgraph Layer2 ["⚙️ TAHAP 2: ORKESTRASI SISTEM & MUTASI DATABASE"]
        direction TB
        ExecCancel["<b>SIPADI Cancellation Engine</b><br/>Memulai Transaksi Database (DB Transaction)"]:::headerNode
        
        subgraph StepA ["1. Mutasi Status & Isolasi Inbox"]
            direction TB
            S1["📌 Ubah status_surat / status_memo -> 'BATAL'"]:::actionNode
            S2["📥 Tarik & Nonaktifkan Akses Dokumen dari Inbox Seluruh Penerima"]:::actionNode
            S1 --> S2
        end

        subgraph StepB ["2. Terminasi Alur & Penomoran"]
            direction TB
            S3["🔗 Bekukan Seluruh Tiket Rantai Disposisi Terkait"]:::actionNode
            S4["🔢 Rollback Kuota Nomor Agenda (Bila Berasal dari Backdate)"]:::actionNode
            S3 --> S4
        end

        subgraph StepC ["3. Keamanan Berkas & Jejak Audit"]
            direction TB
            S5["🛡️ Stamping Cap Fisik PDF: 'DIBATALKAN / VOID'"]:::dangerNode
            S6["📜 Catat Audit Log Lengkap (User, Waktu, Alasan) ke tb_histori"]:::successNode
            S5 --> S6
        end

        ExecCancel --> StepA
        StepA --> StepB
        StepB --> StepC
    end

    subgraph Layer3 ["🏁 TAHAP 3: TERMINASI STATUS FINAL"]
        direction TB
        DoneCancel(["Dokumen Berhasil Dibatalkan, Terkunci & Diarsipkan Permanen"]):::finishNode
    end

    DirectDraft --> ExecCancel
    FormReason --> ExecCancel
    StepC --> DoneCancel
`
    },
    {
        name: '09_class_diagram_model',
        title: 'ENTITY RELATIONSHIP & CLASS ARCHITECTURE MODEL',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph PackageMaster ["🏢 DOMAIN MASTER KEPEGAWAIAN & JABATAN"]
        direction TB
        M_User["<b>User (Akun Login)</b><br/>id, username, password, email"]:::headerNode
        M_Karyawan["<b>Karyawan (Data Induk Pegawai)</b><br/>id_karyawan, nik, nama_karyawan, email"]:::actionNode
        M_Assignment["<b>JabatanAssignment (Penugasan)</b><br/>id, karyawan_id, jabatan_id, tipe, is_active"]:::successNode
        M_Jabatan["<b>Jabatan (Struktur Jabatan)</b><br/>id_jabatan, nama_jabatan, id_lvjabatan"]:::actionNode
        M_LvJabatan["<b>LvJabatan (Hierarki Eselon)</b><br/>id_lvjabatan, squence_lvjabatan, level_name"]:::actionNode

        M_User -->|relasi 1:1| M_Karyawan
        M_Karyawan -->|relasi 1:N| M_Assignment
        M_Assignment -->|relasi N:1| M_Jabatan
        M_Jabatan -->|relasi N:1| M_LvJabatan
    end

    subgraph PackageSSOT ["🏛️ DOMAIN MODERN CANONICAL (SSOT)"]
        direction TB
        SSOT_Recipient["<b>DocumentRecipient (Penerima SSOT)</b><br/>id, document_type, document_id<br/>recipient_type, recipient_group (TO/CC)<br/>assignment_id, custom_name, sequence"]:::successNode
        SSOT_Actor["<b>DocumentActor (Aktor Dokumen)</b><br/>id, document_type, document_id<br/>actor_role (creator/reviewer/signer)<br/>assignment_id, step_order, status"]:::successNode
    end

    subgraph PackageCore ["📄 DOMAIN TRANSAKSI DOKUMEN"]
        direction TB
        Doc_Surat["<b>SuratKeluar (Surat Dinas)</b><br/>id_surat_keluar, nomor_surat, perihal<br/>status_surat, file_surat, konseptor_id"]:::actionNode
        Doc_Memo["<b>Memo (Memorandum Elektronik)</b><br/>id_memo, nomor_memo, perihal, status_memo"]:::actionNode
        Doc_Tugas["<b>SuratTugas (Penugasan Dinas)</b><br/>id_surat_tugas, nomor_surat_tugas, perihal"]:::actionNode
    end

    subgraph PackageDist ["📥 DOMAIN DISTRIBUSI & DISPOSISI"]
        direction TB
        Inbox_Doc["<b>DocumentInbox (Kotak Masuk Digital)</b><br/>id, recipient_id, read_at, is_archived"]:::actionNode
        Disp_Surat["<b>DisposisiSurat (Rantai Disposisi)</b><br/>id_disposisi, parent_id_disposisi, instruksi"]:::actionNode
    end

    M_Assignment -.->|Penerima Tugas| SSOT_Recipient
    M_Assignment -.->|Aktor Persetujuan| SSOT_Actor

    SSOT_Recipient -->|Menghubungkan| Doc_Surat
    SSOT_Recipient -->|Menghubungkan| Doc_Memo
    SSOT_Recipient -->|Menghubungkan| Doc_Tugas

    SSOT_Actor -->|Mengawal Alur| Doc_Surat
    SSOT_Actor -->|Mengawal Alur| Doc_Memo
    SSOT_Actor -->|Mengawal Alur| Doc_Tugas

    Doc_Surat -->|Distribusi| Inbox_Doc
    Doc_Memo -->|Distribusi| Inbox_Doc
    Inbox_Doc -->|Tindak Lanjut| Disp_Surat
`
    }
];

console.log(`Starting Enterprise Renderer for ${diagramsData.length} diagrams...`);

let renderedCount = 0;
const svgs = {};

const server = http.createServer((req, res) => {
    const parsedUrl = new URL(req.url, 'http://localhost:9876');

    if (req.method === 'GET' && parsedUrl.pathname === '/mermaid.min.js') {
        res.writeHead(200, { 'Content-Type': 'application/javascript' });
        res.end(fs.readFileSync('E:/Local/SIPADI/mermaid.min.js'));
        return;
    }

    if (req.method === 'GET' && parsedUrl.pathname === '/') {
        res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        res.end(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>Enterprise Mermaid Renderer</title>
                <script src="/mermaid.min.js"></script>
                <style>
                    body { font-family: 'Segoe UI', Arial, sans-serif; background: #fff; }
                </style>
            </head>
            <body>
                <h2>Rendering Enterprise Diagrams...</h2>
                <div id="render-area"></div>
                <script>
                    const diagrams = ${JSON.stringify(diagramsData)};
                    mermaid.initialize({
                        startOnLoad: false,
                        theme: 'base',
                        themeVariables: {
                            fontFamily: 'Segoe UI, Arial, sans-serif',
                            fontSize: '14px',
                            lineColor: '#334155',
                            primaryColor: '#f8fafc',
                            primaryBorderColor: '#64748b'
                        },
                        flowchart: { htmlLabels: true, curve: 'basis' },
                        sequence: { showSequenceNumbers: true, actorFontSize: '14px', messageFontSize: '13px' }
                    });

                    window.onerror = function(msg, url, line) {
                        fetch('/console-log?msg=' + encodeURIComponent('ERROR: ' + msg + ' at ' + line));
                    };
                    console.log = function(...args) {
                        fetch('/console-log?msg=' + encodeURIComponent(args.join(' ')));
                    };
                    console.error = function(...args) {
                        fetch('/console-log?msg=' + encodeURIComponent('ERR: ' + args.join(' ')));
                    };

                    async function renderAll() {
                        fetch('/console-log?msg=' + encodeURIComponent('renderAll started with ' + diagrams.length + ' diagrams'));
                        for (let d of diagrams) {
                            try {
                                fetch('/console-log?msg=' + encodeURIComponent('Rendering ' + d.name));
                                const renderDiv = document.createElement('div');
                                renderDiv.id = 'container_' + d.name;
                                document.getElementById('render-area').appendChild(renderDiv);
                                const { svg } = await mermaid.render('svg_' + d.name, d.code);
                                fetch('/console-log?msg=' + encodeURIComponent('Rendered ' + d.name + ', sending to save-svg'));
                                await fetch('/save-svg?name=' + encodeURIComponent(d.name), {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'image/svg+xml' },
                                    body: svg
                                });
                            } catch (err) {
                                fetch('/console-log?msg=' + encodeURIComponent('Catch err for ' + d.name + ': ' + String(err)));
                                await fetch('/log-error?name=' + encodeURIComponent(d.name), {
                                    method: 'POST',
                                    body: String(err)
                                });
                            }
                        }
                        await fetch('/finish', { method: 'POST' });
                    }

                    renderAll();
                </script>
            </body>
            </html>
        `);
    } else if (req.method === 'GET' && parsedUrl.pathname === '/console-log') {
        const msg = parsedUrl.searchParams.get('msg');
        console.log('[BROWSER]', msg);
        res.writeHead(200);
        res.end('OK');
    } else if (req.method === 'POST' && parsedUrl.pathname === '/save-svg') {
        const name = parsedUrl.searchParams.get('name');
        let body = '';
        req.on('data', chunk => body += chunk);
        req.on('end', () => {
            const svgFilePath = path.join(diagramsDir, `${name}.svg`);
            fs.writeFileSync(svgFilePath, body, 'utf8');
            svgs[name] = body;
            renderedCount++;
            const m = body.match(/viewBox="([^"]+)"/);
            const vb = m ? m[1] : 'unknown';
            console.log(`[${renderedCount}/${diagramsData.length}] Saved ${name}.svg | viewBox: ${vb} (${body.length} bytes)`);
            res.writeHead(200);
            res.end('OK');
        });
    } else if (req.method === 'POST' && parsedUrl.pathname === '/log-error') {
        const name = parsedUrl.searchParams.get('name');
        let body = '';
        req.on('data', chunk => body += chunk);
        req.on('end', () => {
            console.error(`FAILED rendering ${name}: ${body}`);
            renderedCount++;
            res.writeHead(200);
            res.end('OK');
        });
    } else if (req.method === 'POST' && parsedUrl.pathname === '/finish') {
        res.writeHead(200);
        res.end('OK');
        console.log('All Enterprise diagrams processed successfully!');
        setTimeout(() => {
            buildEnterpriseFiles();
        }, 500);
    } else {
        res.writeHead(404);
        res.end('Not Found');
    }
});

server.listen(9876, () => {
    console.log('Enterprise Renderer server listening on port 9876');
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const edgeCmd = `"${edgePath}" --headless --no-sandbox --disable-gpu --user-data-dir="C:\\Users\\ITDEV01\\AppData\\Local\\Temp\\edge_mermaid_tmp" http://localhost:9876/`;
    exec(edgeCmd, (err) => {
        if (err) console.error('Edge exited with:', err);
    });
});

function buildEnterpriseFiles() {
    // 1. Read master markdown from old folder and inject enhanced diagrams
    const oldMdPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md';
    let masterMd = fs.readFileSync(oldMdPath, 'utf8');

    // Replace the 9 mermaid code blocks in masterMd with the new enterprise codes
    let diagIdx = 0;
    masterMd = masterMd.replace(/```mermaid\r?\n([\s\S]*?)```/g, () => {
        const item = diagramsData[diagIdx];
        diagIdx++;
        if (item) {
            return `\`\`\`mermaid\n${item.code}\n\`\`\``;
        }
        return '```mermaid\n```';
    });

    // Write enhanced markdown to new directory
    fs.writeFileSync(mdPath, masterMd, 'utf8');
    console.log(`Saved Enterprise Markdown: ${mdPath}`);

    // 2. Generate HTML with Enterprise Executive Card Styling
    let htmlContent = markdownToHtmlEnterprise(masterMd);

    const fullHtml = `
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Panduan & Dokumentasi Alur Sistem SIPADI (Enterprise Edition) - PT Sang Hyang Seri</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 14mm 18mm 14mm;
            @bottom-right {
                content: counter(page);
                font-family: 'Segoe UI', Arial, sans-serif;
                font-size: 8pt;
                color: #64748b;
            }
        }
        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            line-height: 1.55;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }
        .header-cover {
            text-align: center;
            border-bottom: 3px double #0f172a;
            padding-bottom: 18px;
            margin-bottom: 25px;
        }
        .header-cover .company-title {
            font-size: 15pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        .header-cover .holding-title {
            font-size: 10pt;
            font-weight: 600;
            color: #059669;
            margin-bottom: 12px;
        }
        .header-cover .doc-title {
            font-size: 13pt;
            font-weight: 700;
            color: #1e3a8a;
            background: #f8fafc;
            display: inline-block;
            padding: 8px 24px;
            border-radius: 6px;
            border: 1.5px solid #cbd5e1;
        }
        .header-cover .doc-subtitle {
            font-size: 9pt;
            color: #64748b;
            margin-top: 6px;
        }
        h1 { display: none; }
        h2 {
            font-size: 12pt;
            font-weight: 700;
            color: #0f172a;
            border-bottom: 2px solid #0284c7;
            padding-bottom: 4px;
            margin-top: 24px;
            margin-bottom: 10px;
        }
        h3 {
            font-size: 10.5pt;
            font-weight: 600;
            color: #0369a1;
            margin-top: 16px;
            margin-bottom: 6px;
        }
        p {
            margin: 6px 0;
            text-align: justify;
        }
        ul, ol {
            margin: 6px 0 10px 22px;
            padding: 0;
        }
        li { margin-bottom: 4px; }
        hr {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 18px 0;
        }
        .doc-table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 16px 0;
            font-size: 8.5pt;
        }
        .doc-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: 600;
            text-align: left;
            padding: 7px 10px;
            border: 1px solid #0f172a;
        }
        .doc-table td {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .doc-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .callout {
            border-left: 4px solid #0284c7;
            background-color: #f0f9ff;
            padding: 10px 14px;
            margin: 12px 0;
            border-radius: 0 6px 6px 0;
            font-size: 9pt;
        }
        .callout-note {
            border-left-color: #0284c7;
            background-color: #f0f9ff;
        }
        .callout-tip {
            border-left-color: #059669;
            background-color: #f0fdf4;
        }

        /* ENTERPRISE CARD WRAPPER */
        .diagram-card {
            margin: 22px 0;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            page-break-inside: avoid;
            overflow: hidden;
        }
        .diagram-card-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
            padding: 9px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .diagram-card-title {
            font-size: 9.5pt;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .diagram-card-badge {
            font-size: 7.5pt;
            background: rgba(255, 255, 255, 0.2);
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .diagram-card-body {
            padding: 16px;
            background: #ffffff;
            text-align: center;
        }
        .diagram-card-body svg {
            max-width: 100% !important;
            height: auto !important;
            display: block;
            margin: 0 auto;
        }
        .chapter-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
    <div class="header-cover">
        <div class="company-title">PT SANG HYANG SERI</div>
        <div class="holding-title">MEMBER OF ID FOOD (HOLDING PANGAN INDONESIA)</div>
        <div class="doc-title">BUKU PANDUAN & DOKUMENTASI ALUR SISTEM SIPADI</div>
        <div class="doc-subtitle">EDISI ARSITEKTUR ENTERPRISE • STANDAR TATA NASKAH DINAS & SSOT JABATAN</div>
    </div>

    ${htmlContent}
</body>
</html>
    `;

    fs.writeFileSync(htmlPath, fullHtml, 'utf8');
    console.log(`Saved Enterprise Printable HTML: ${htmlPath}`);

    // 3. Generate PDF via Edge
    console.log('Generating Enterprise PDF via Edge...');
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfPath}" --print-to-pdf-no-header file:///${htmlPath.replace(/\\\\/g, '/')}`;

    exec(edgeCmd, (err, stdout, stderr) => {
        if (err) {
            console.error('Error generating PDF:', err);
        } else {
            const stats = fs.statSync(pdfPath);
            console.log(`Enterprise PDF successfully generated: ${pdfPath} (${stats.size} bytes)`);
        }

        // 4. Create README in new directory
        const readmeContent = `# Dokumentasi Alur Sistem SIPADI (Edisi Enterprise)

Repositori ini memuat **Buku Panduan & Dokumentasi Komprehensif Alur Sistem SIPADI (Sistem Informasi Persuratan & Disposisi)** versi **Enterprise Architecture**, yang ditata khusus untuk kemudahan telaah bersama Tim IT Server, Pengembang, dan Manajemen Korporasi.

---

## Berkas Dokumentasi
1. **\`DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf\`**: Dokumen resmi siap cetak/baca berformat PDF dengan layout grafis berstandar Enterprise. Seluruh diagram memiliki rasio aspek proporsional dan teks tajam terbaca.
2. **\`DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md\`**: Master naskah dokumen dalam format GitHub Markdown lengkap dengan 8 Bab panduan operasional & teknis.
3. **\`printable_enterprise.html\`**: Source HTML dengan styling kartu eksekutif (*Enterprise Card UI*) untuk render PDF.
4. **\`diagrams/\`**: Koleksi 9 berkas diagram arsitektur format SVG beresolusi tinggi (*Vector Scalable Graphics*).

---

## Daftar 9 Diagram Arsitektur Enterprise
1. **01 Peta Global Arsitektur Alur SIPADI**: Alur Login multi-assignment hingga 5 pilar modul utama.
2. **02 Resolusi Data Era Dokumen**: Arsitektur Dual-Engine Read Adapter (SSOT Modern vs Fallback Historis).
3. **03 Modul Rekam Activity Diagram**: Alur tahap-per-tahap perekaman naskah dinas dan penentuan tembusan jabatan.
4. **04 Kotak Proses Sequence Diagram**: Interaksi sekuensial Konseptor, Reviewer bertingkat, Signer, dan PDF Engine.
5. **05 Rantai Disposisi Flowchart**: Alur intake naskah masuk hingga lembar disposisi bertingkat (*tree hierarchy*).
6. **06 Modul Arsip Flowchart**: Hak akses, mesin pencarian metadata/full-text, dan pengambilan PDF arsip sah.
7. **07 Siklus Hidup Status Dokumen**: State machine transisi status naskah (Draft s.d. Terbit Sah & Batal).
8. **08 Pembatalan Dokumen Flowchart**: Alur pembatalan terstruktur 3-tahap (Validasi, Orkestrator Multi-Modul, Status Void).
9. **09 Class Diagram & Entity Relationship**: Arsitektur relasi model tabel master, transaksional, SSOT, dan disposisi.
`;
        fs.writeFileSync(readmePath, readmeContent, 'utf8');
        console.log(`Saved Enterprise README: ${readmePath}`);
        console.log('ALL TASKS COMPLETED SUCCESSFULLY!');
        process.exit(0);
    });
}

function markdownToHtmlEnterprise(md) {
    let html = md;

    // Headings
    html = html.replace(/^### (.*$)/gim, '<h3>$1</h3>');
    html = html.replace(/^## (.*$)/gim, '<div class="chapter-break"></div><h2>$1</h2>');
    html = html.replace(/^# (.*$)/gim, '<h1>$1</h1>');

    // Bold & italic
    html = html.replace(/\*\*(.*?)\*\*/gim, '<strong>$1</strong>');
    html = html.replace(/\*(.*?)\*/gim, '<em>$1</em>');

    // Horizontal rules
    html = html.replace(/^---$/gim, '<hr/>');

    // Tables
    html = html.replace(/\n\|(.*)\|\r?\n\|([-: |]+)\|\r?\n((?:\|.*\|\r?\n?)*)/g, (match, header, separator, rows) => {
        const ths = header.split('|').map(s => s.trim()).filter(s => s.length > 0).map(s => `<th>${s}</th>`).join('');
        const rowLines = rows.trim().split('\n');
        const trs = rowLines.map(r => {
            const tds = r.split('|').map(s => s.trim()).filter(s => s.length > 0).map(s => `<td>${s}</td>`).join('');
            return `<tr>${tds}</tr>`;
        }).join('\n');
        return `\n<table class="doc-table">\n<thead><tr>${ths}</tr></thead>\n<tbody>\n${trs}</tbody>\n</table>\n`;
    });

    // Unordered lists
    html = html.replace(/^\s*-\s+(.*$)/gim, '<ul><li>$1</li></ul>');
    html = html.replace(/<\/ul>\s*<ul>/gim, '');

    // Ordered lists
    html = html.replace(/^\s*\d+\.\s+(.*$)/gim, '<ol><li>$1</li></ol>');
    html = html.replace(/<\/ol>\s*<ol>/gim, '');

    // Callout notes
    html = html.replace(/> \[!NOTE\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-note"><strong>CATATAN:</strong><p>$1</p></div>');
    html = html.replace(/> \[!TIP\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-tip"><strong>PETUNJUK:</strong><p>$1</p></div>');

    // Diagrams replacement with Enterprise Card UI
    let diagIdx = 0;
    html = html.replace(/!\[(.*?)\]\(diagrams\/(.*?)\.svg\)[\s\S]*?```mermaid[\s\S]*?```/g, (match, alt, name) => {
        const item = diagramsData[diagIdx] || { title: alt, name: name };
        diagIdx++;
        const svgContent = svgs[item.name] || '';
        return `
            <div class="diagram-card">
                <div class="diagram-card-header">
                    <div class="diagram-card-title">DIAGRAM ${diagIdx}: ${item.title}</div>
                    <div class="diagram-card-badge">ENTERPRISE ARCHITECTURE</div>
                </div>
                <div class="diagram-card-body">
                    ${svgContent}
                </div>
            </div>
        `;
    });

    // Paragraphs
    html = html.split('\n\n').map(p => {
        p = p.trim();
        if (p.startsWith('<h') || p.startsWith('<table') || p.startsWith('<ul') || p.startsWith('<ol') || p.startsWith('<div') || p.startsWith('<hr')) {
            return p;
        }
        return `<p>${p}</p>`;
    }).join('\n');

    return html;
}
