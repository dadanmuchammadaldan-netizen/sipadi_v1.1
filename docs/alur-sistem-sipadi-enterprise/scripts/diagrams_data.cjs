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
        title: 'PETA GLOBAL ALUR SISTEM SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph TopBar ["1. AUTENTIKASI & JABATAN AKTIF"]
        direction LR
        Start(["Login Akun SIPADI"]):::headerNode --> CheckRole{"Multi-Jabatan?"}:::gateNode
        CheckRole -- "Ya" --> SwitchRole["Pilih Sesi Jabatan (Definitif / Plh / Plt)<br/>&nbsp;"]:::actionNode
        CheckRole -- "Tidak" --> SingleRole["Jabatan Default<br/>&nbsp;"]:::actionNode
        SwitchRole --> Dashboard["Dashboard Utama SIPADI<br/>&nbsp;"]:::successNode
        SingleRole --> Dashboard
    end

    subgraph Pillars ["2. WORKSPACE MENU SISTEM SIPADI"]
        direction TB
        subgraph RowPillar1 ["Pilar I: Pembuatan, Pengesahan & Distribusi"]
            direction LR
            M_Rekam["Menu Rekam<br/>Surat Keluar / Memo / Masuk<br/>&nbsp;"]:::actionNode
            M_KotakProses["Menu Kotak Proses<br/>Draft -> Review -> TTE Sah<br/>&nbsp;"]:::actionNode
            M_Inbox["Menu Surat & Memorandum<br/>Masuk, Keluar, CC & Disposisi<br/>&nbsp;"]:::actionNode
            M_Rekam -->|Kirim| M_KotakProses
            M_KotakProses -->|Terbit Sah| M_Inbox
        end

        subgraph RowPillar2 ["Pilar II: Penyimpanan Arsip & Pembatalan"]
            direction LR
            M_Arsip["Menu Arsip SIPADI<br/>Pencarian Dokumen & Unduh PDF Sah<br/>&nbsp;"]:::successNode
            M_Batal["Menu Batal (Surat & Memo)<br/>Pembatalan Dokumen Terbit (Void)<br/>&nbsp;"]:::dangerNode
            M_Inbox -->|Arsip Otomatis| M_Arsip
            M_Arsip -.->|Bila Perlu Batal| M_Batal
        end
        RowPillar1 ==> RowPillar2
    end

    Dashboard ==> Pillars
`
    },
    {
        name: '02_resolusi_data_era_dokumen',
        title: 'RESOLUSI DATA DOKUMEN (DUAL-ENGINE READ ADAPTER)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Step1 ["1. PERMINTAAN BUKA DOKUMEN"]
        direction LR
        ReqDoc(["Buka Dokumen (Web / Cetak PDF / Arsip)"]):::headerNode --> CheckEngine{"Ada Data SSOT?"}:::gateNode
    end

    subgraph Step2 ["2. DUAL-ENGINE ADAPTER RESOLUTION"]
        direction LR
        subgraph EngineModern ["JALUR MODERN (SSOT 100% ASSIGNMENT)"]
            direction TB
            Mod1["Baca tb_document_recipients:<br/>• Kepada: type = TO (Urutan sequence)<br/>• Tembusan: type = CC (Jabatan Saja, Tanpa Nama)<br/>&nbsp;"]:::successNode
            Mod2["Baca tb_document_actors:<br/>• Konseptor, Pemeriksa & Penandatangan<br/>&nbsp;"]:::successNode
            Mod1 --> Mod2
        end

        subgraph EngineLegacy ["JALUR DATA LAMA (FALLBACK ADAPTER)"]
            direction TB
            Leg1{"Cek Relasi"}:::gateNode
            Leg2["Fallback Relasional:<br/>tb_penerima_surat_keluar / tembusan<br/>&nbsp;"]:::warningNode
            Leg3["Fallback Teks Bebas:<br/>tujuan_surat multiline<br/>&nbsp;"]:::warningNode
            Leg1 -- "Ada Relasi" --> Leg2
            Leg1 -- "Teks Saja" --> Leg3
        end

        CheckEngine -- "Ya (Dokumen Baru)" --> EngineModern
        CheckEngine -- "Tidak (Dokumen Lama)" --> EngineLegacy
    end

    subgraph Step3 ["3. OUTPUT RESMI TANPA ERROR"]
        direction LR
        UnifiedPayload["Standarisasi Payload Sesuai Format Era<br/>&nbsp;"]:::actionNode --> OutputFinal(["Tampilan Web Presisi / Cetak PDF Sah"]):::finishNode
        EngineModern --> UnifiedPayload
        EngineLegacy --> UnifiedPayload
    end

    Step1 ==> Step2
    Step2 ==> Step3
`
    },
    {
        name: '03_modul_rekam_activity',
        title: 'ACTIVITY DIAGRAM MODUL REKAM',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Stage1 ["TAHAP I: INISIASI & PENERIMA"]
        direction LR
        subgraph SubA ["1. Format & Unit"]
            direction TB
            R1([Buka Menu Rekam]):::headerNode --> R2["Pilih Format:<br/>Surat Keluar / Memo / Tugas<br/>&nbsp;"]:::actionNode
            R2 --> R3["Muat Identitas Unit Kerja<br/>dari Jabatan Assignment Aktif<br/>&nbsp;"]:::actionNode
        end
        subgraph SubB ["2. Metadata & Tujuan"]
            direction TB
            R4["Isi Metadata:<br/>Perihal, Sifat, Klasifikasi Arsip<br/>&nbsp;"]:::actionNode
            R5["Pilih Tujuan Kepada<br/>(Assignment / Eksternal)<br/>&nbsp;"]:::actionNode
            R6["Pilih Tembusan: HANYA Jabatan Saja<br/>(Tanpa Nama Karyawan)<br/>&nbsp;"]:::actionNode
            R4 --> R5 --> R6
        end
        SubA --> SubB
    end

    subgraph Stage2 ["TAHAP II: PEMERIKSA & PENGIRIMAN"]
        direction LR
        subgraph SubC ["3. Verifikator & Konten"]
            direction TB
            R7["Pilih Urutan Pemeriksa & Signer<br/>&nbsp;"]:::actionNode
            R8["Tulis Batang Tubuh & Unggah Lampiran<br/>&nbsp;"]:::actionNode
            R7 --> R8
        end
        subgraph SubD ["4. Gerbang Simpan"]
            direction TB
            R9{"Pilih Aksi"}:::gateNode
            R9 -- "Simpan Draf" --> R_Draft["Kotak Proses > Draft<br/>&nbsp;"]:::warningNode
            R9 -- "Kirim Persetujuan" --> R_Review["Kotak Proses > Persetujuan<br/>&nbsp;"]:::successNode
            R_Draft --> R_Done([Selesai]):::finishNode
            R_Review --> R_Done
        end
        SubC --> SubD
    end

    Stage1 ==> Stage2
`
    },
    {
        name: '04_kotak_proses_sequence',
        title: 'SEQUENCE DIAGRAM KOTAK PROSES',
        code: `sequenceDiagram
    autonumber
    actor K as Konseptor
    actor P as Pemeriksa
    actor S as Signer (TTE)
    participant KP as Kotak Proses
    participant DB as Database SIPADI
    participant PDF as Generator PDF & QR

    Note over K,KP: TAHAP 1: PERANCANGAN DRAF
    K->>KP: Buka Menu Rekam & Susun Draf
    K->>KP: Tentukan Urutan Pemeriksa & Signer
    K->>KP: Klik 'Kirim Persetujuan'
    KP->>DB: Status: MENUNGGU_PERSETUJUAN (Reviewer 1)

    Note over P,KP: TAHAP 2: REVIEW BERJENJANG
    P->>KP: Akses Menu Kotak Proses > Persetujuan
    alt Perlu Revisi / Koreksi
        P->>KP: Beri Catatan Koreksi & Kembalikan
        KP->>DB: Status: REVISI (Kembali ke Konseptor)
        K->>KP: Perbaiki Draf & Kirim Ulang
    else Setuju / Approved
        P->>KP: Klik 'Setujui' (Paraf Elektronik)
        KP->>DB: Maju ke Reviewer Berikutnya / Siap Signer
    end

    Note over S,PDF: TAHAP 3: FINALISASI TTE & PENOMORAN
    S->>KP: Akses Menu Kotak Proses > Finalisasi
    S->>KP: Periksa Dokumen Final & Otorisasi TTE
    KP->>PDF: Generate QR Code Sah & Stamping TTE
    KP->>DB: Terbitkan Nomor Dokumen Sah Otomatis
    KP->>DB: Status: SELESAI (Terbit Sah)

    KP-->>K: Notifikasi Dokumen Selesai
    KP-->>DB: Distribusi ke Inbox & Arsip Permanen
`
    },
    {
        name: '05_rantai_disposisi_flowchart',
        title: 'FLOWCHART ALUR SURAT & MEMORANDUM (DISPOSISI)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph RowTop ["1. PENERIMAAN & KAJIAN TINDAK LANJUT"]
        direction LR
        subgraph D1 ["Penerimaan Dokumen Sah"]
            direction TB
            D_In([Dokumen Sah Diterbitkan]):::headerNode --> D_Dist["Distribusi Otomatis"]:::actionNode
            D_Dist --> D_CC["Tembusan (Info / Read-Only)<br/>&nbsp;"]:::warningNode
            D_Dist --> D_TO["Surat/Memo Masuk (Unread)<br/>&nbsp;"]:::actionNode
        end
        subgraph D2 ["Kajian Tindak Lanjut"]
            direction TB
            D_TO --> D_Read["Penerima Buka Dokumen (Read)<br/>&nbsp;"]:::actionNode
            D_Read --> D_Decide{"Perlu Disposisi<br/>ke Bawahan?"}:::gateNode
            D_Decide -- "Tidak" --> D_DoneSelf["Selesaikan Tugas Mandiri<br/>&nbsp;"]:::successNode
        end
    end

    subgraph RowBot ["2. LEMBAR DISPOSISI BERJENJANG"]
        direction LR
        subgraph D3A ["Pengisian & Pengiriman Arahan"]
            direction TB
            D_Decide -- "Ya" --> D_Form["Isi Lembar Disposisi:<br/>• Sifat Urgensi (Biasa/Penting/Segera)<br/>• Instruksi Arahan & Target Jabatan<br/>&nbsp;"]:::actionNode
            D_Form --> D_Send["Kirim Disposisi (Tercatat di Disposisi Keluar)<br/>&nbsp;"]:::actionNode
        end
        subgraph D3B ["Penerimaan & Eksekusi Bawahan"]
            direction TB
            D_Send --> D_Sub["Muncul di Disposisi Masuk Bawahan<br/>&nbsp;"]:::actionNode
            D_Sub --> D_SubCheck{"Disposisi<br/>Lanjutan?"}:::gateNode
            D_SubCheck -- "Ya" --> D_Form
            D_SubCheck -- "Tidak" --> D_Exec["Bawahan Eksekusi Instruksi<br/>&nbsp;"]:::successNode
        end
    end

    RowTop ==> RowBot
    D_DoneSelf --> D_End([Selesai]):::finishNode
    D_Exec --> D_End
`
    },
    {
        name: '06_modul_arsip_flowchart',
        title: 'FLOWCHART MODUL ARSIP SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph TopIngest ["1. INGESTI ARSIP & OTORISASI AKSES"]
        direction LR
        subgraph IngestCol ["Penerimaan Ingesti"]
            direction TB
            A_Doc([Dokumen Terbit Sah / Selesai]):::headerNode --> A_Ingest["Ingesti Otomatis ke Menu Arsip<br/>&nbsp;"]:::actionNode
            A_Ingest --> A_Index["Pemberian Kode Klasifikasi Arsip<br/>&nbsp;"]:::actionNode
        end
        subgraph AuthCol ["Otorisasi Hak Baca"]
            direction TB
            A_Index --> A_Auth{"Tingkat Kerahasiaan Dokumen"}:::gateNode
            A_Auth -- "Biasa / Terbuka" --> A_Org["Akses Seluruh Unit Organisasi<br/>&nbsp;"]:::actionNode
            A_Auth -- "Rahasia / Terbatas" --> A_Unit["HANYA Unit Pembuat & Penerima<br/>&nbsp;"]:::warningNode
        end
    end

    subgraph SearchMod ["2. PENCARIAN & PEMANFAATAN DOKUMEN ARSIP"]
        direction LR
        A_User([User Cari Arsip]):::headerNode --> A_Search["Pencarian Cepat Metadata<br/>(Nomor, Perihal, Rentang Tanggal)<br/>&nbsp;"]:::actionNode
        A_Search --> A_Result["Tampilkan Daftar Arsip Sah<br/>&nbsp;"]:::successNode
        A_Result --> A_View["Pratinjau Dokumen Online<br/>&nbsp;"]:::actionNode
        A_Result --> A_PDF["Unduh PDF Sah Ber-QR Code<br/>&nbsp;"]:::finishNode
    end

    TopIngest ==> SearchMod
`
    },
    {
        name: '07_siklus_status_dokumen',
        title: 'SIKLUS STATUS DOKUMEN SIPADI',
        code: `stateDiagram-v2
    [*] --> DRAFT: Konseptor Rekam Dokumen
    DRAFT --> MENUNGGU_PERSETUJUAN: Kirim ke Pemeriksa
    DRAFT --> BATAL: Dibatalkan Konseptor

    MENUNGGU_PERSETUJUAN --> REVISI: Pemeriksa Minta Perbaikan
    REVISI --> MENUNGGU_PERSETUJUAN: Konseptor Perbaiki & Kirim Ulang
    REVISI --> BATAL: Dibatalkan Konseptor

    MENUNGGU_PERSETUJUAN --> SIAP_FINALISASI: Seluruh Pemeriksa Setuju
    SIAP_FINALISASI --> SELESAI: Penandatangan Otorisasi TTE (QR Sah)
    SIAP_FINALISASI --> BATAL: Dibatalkan

    SELESAI --> BATAL_SAH: Pembatalan Resmi Berita Acara (Void)
    BATAL --> [*]
    BATAL_SAH --> [*]
`
    },
    {
        name: '08_pembatalan_dokumen_flowchart',
        title: 'FLOWCHART PEMBATALAN SURAT & MEMORANDUM',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Batal1 ["1. VALIDASI WEWENANG PEMBATALAN"]
        direction LR
        B_Start([Permohonan Batal]):::headerNode --> B_State{"Status Dokumen?"}:::gateNode
        B_State -- "Draft / Revisi" --> B_DraftCancel["Batal Draf Langsung oleh Konseptor<br/>&nbsp;"]:::actionNode
        B_State -- "Selesai (Terbit)" --> B_CheckAuth{"Wewenang:<br/>Maker / Signer / Admin?"}:::gateNode
        B_CheckAuth -- "Tidak Berhak" --> B_Reject["Ditolak: Tidak Berhak<br/>&nbsp;"]:::dangerNode
        B_CheckAuth -- "Berwenang" --> B_InputReason["Input Alasan Berita Acara Batal<br/>&nbsp;"]:::actionNode
    end

    subgraph Batal2 ["2. EKSEKUSI DATABASE & PEMBATALAN FISIK"]
        direction LR
        subgraph SubMutasi ["Mutasi Data & Akses"]
            direction TB
            B_Exec(["Eksekusi Database"]):::headerNode --> BA1["Ubah Status: BATAL / BATAL_SAH<br/>&nbsp;"]:::dangerNode
            BA1 --> BA2["Tarik dari Seluruh Inbox & CC<br/>&nbsp;"]:::actionNode
            BA2 --> BA3["Kunci Watermark Cap DIBATALKAN<br/>&nbsp;"]:::warningNode
        end
        subgraph SubAudit ["Pengendalian & Jejak Audit"]
            direction TB
            BA3 --> BA4["Kembalikan Kuota Nomor (Bila Backdate)<br/>&nbsp;"]:::successNode
            BA4 --> BA5["Catat Audit Log Keamanan & Waktu<br/>&nbsp;"]:::actionNode
            BA5 --> B_Done([Dokumen Resmi Berstatus Batal]):::finishNode
        end
        SubMutasi --> SubAudit
    end

    B_DraftCancel --> B_Exec
    B_InputReason --> B_Exec
    Batal1 ==> Batal2
`
    },
    {
        name: '09_class_diagram_model',
        title: 'MODEL ENTITY RELATIONSHIP ARSITEKTUR SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Row1Master ["1. MASTER PEGAWAI & ARSITEKTUR SSOT JABATAN"]
        direction LR
        subgraph M1 ["Master Pegawai & Struktur"]
            direction TB
            Karyawan["<b>tb_karyawan</b><br/>id_karyawan, nik, nama_karyawan<br/>&nbsp;"]:::headerNode
            Assignment["<b>tb_jabatan_assignment</b><br/>id, karyawan_id, jabatan_id, tipe, status<br/>&nbsp;"]:::successNode
            Jabatan["<b>tb_jabatan</b><br/>id_jabatan, nama_jabatan, unit_id<br/>&nbsp;"]:::actionNode
            Karyawan -->|Penugasan| Assignment
            Jabatan -->|Ditugaskan| Assignment
        end

        subgraph M2 ["SSOT Recipient & Actor"]
            direction TB
            DocRecip["<b>tb_document_recipients</b><br/>id, document_type, document_id<br/>recipient_type, recipient_group (TO/CC)<br/>assignment_id, custom_name, sequence<br/>&nbsp;"]:::successNode
            DocActor["<b>tb_document_actors</b><br/>id, document_type, document_id<br/>actor_role (creator/reviewer/signer)<br/>assignment_id, step_order, status<br/>&nbsp;"]:::successNode
            Assignment -.->|Penerima Tugas| DocRecip
            Assignment -.->|Rantai Persetujuan| DocActor
        end
    end

    subgraph Row2Core ["2. TRANSAKSI DOKUMEN & DISTRIBUSI"]
        direction LR
        subgraph T1 ["Entitas Dokumen Transaksional"]
            direction TB
            SuratKeluar["<b>tb_surat_keluar</b><br/>id_surat_keluar, nomor_surat, perihal<br/>status_surat, file_surat<br/>&nbsp;"]:::actionNode
            Memo["<b>tb_memo</b><br/>id_memo, nomor_memo, perihal<br/>status_memo, file_memo<br/>&nbsp;"]:::actionNode
            SuratMasuk["<b>tb_surat_masuk</b><br/>id_surat_masuk, nomor_agenda, asal_surat<br/>&nbsp;"]:::actionNode
        end

        subgraph T2 ["Kotak Masuk & Disposisi"]
            direction TB
            DocInbox["<b>tb_document_inbox</b><br/>id, recipient_id, read_at, is_archived<br/>&nbsp;"]:::actionNode
            Disposisi["<b>tb_disposisi</b><br/>id_disposisi, parent_id_disposisi, instruksi<br/>&nbsp;"]:::actionNode
            DocInbox --> Disposisi
        end
    end

    DocRecip --> SuratKeluar
    DocRecip --> Memo
    DocRecip --> SuratMasuk
    SuratKeluar --> DocInbox
    Memo --> DocInbox
    SuratMasuk --> DocInbox

    Row1Master ==> Row2Core
`
    },
    {
        name: '10_alur_aktivitas_aktor_sipadi',
        title: 'ALUR AKTIVITAS & PERAN AKTOR SISTEM SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Row1 ["BAGIAN I: OPERASIONAL PERSURATAN & PENDAMPINGAN"]
        direction LR
        subgraph A1 ["1. USER BIASA (STAF / KONSEPTOR)"]
            direction TB
            A_1(["Login & Sesi"]):::headerNode --> A_2["Rekam Draf Surat / Memo<br/>&nbsp;"]:::actionNode
            A_2 --> A_3["Kotak Masuk: Baca Dokumen<br/>&nbsp;"]:::actionNode
            A_3 --> A_4["Tindak Lanjut / Disposisi<br/>&nbsp;"]:::successNode
        end

        subgraph A2 ["2. SEKRETARIS PENDAMPING"]
            direction TB
            B_1(["Terima Surat Fisik"]):::headerNode --> B_2["Scan PDF & Rekam Surat Masuk<br/>&nbsp;"]:::actionNode
            B_2 --> B_3["Auto-Detect via tb_hirarki<br/>&nbsp;"]:::warningNode
            B_3 --> B_4["Agenda Masuk Pimpinan<br/>&nbsp;"]:::successNode
        end
        A_2 ~~~ B_2
    end

    subgraph Row2 ["BAGIAN II: PENGENDALIAN TANGGAL & ADMINISTRASI MASTER"]
        direction LR
        subgraph A3 ["3. PIC BACKDATE"]
            direction TB
            C_1(["Akses KuotaBackdate"]):::headerNode --> C_2["Alokasi Kuota Nomor Dokumen<br/>&nbsp;"]:::actionNode
            C_2 --> C_3["Validasi Tanggal Lampau<br/>&nbsp;"]:::gateNode
            C_3 --> C_4["Audit Log tb_history<br/>&nbsp;"]:::finishNode
        end

        subgraph A4 ["4. SUPERADMIN"]
            direction TB
            D_1(["Panel Superadmin"]):::headerNode --> D_2["Kelola Akun Pegawai & Struktur<br/>&nbsp;"]:::actionNode
            D_2 --> D_3["Kelola Assignment (Dual-Entry)<br/>&nbsp;"]:::warningNode
            D_3 --> D_4["Kop Surat, Format & Audit Batal<br/>&nbsp;"]:::finishNode
        end
        C_2 ~~~ D_2
    end

    Row1 ==> Row2
`
    },
    {
        name: '11_alur_penambahan_assignment_jabatan',
        title: 'ALUR PENAMBAHAN ASSIGNMENT JABATAN (DUAL-ENTRY PATH)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph BoxPaths ["1 & 2. DUAL-ENTRY INPUT PATHWAYS"]
        direction LR
        subgraph PathA ["JALUR A: VIA MENU MASTER ASSIGNMENT"]
            direction TB
            A0(["Menu Master"]):::headerNode --> A1["Master Data > Assignment Jabatan<br/>&nbsp;"]:::actionNode
            A1 --> A2["Klik 'Tambah Assignment'<br/>&nbsp;"]:::actionNode
            A2 --> A3["Pilih Pegawai & Jabatan Target<br/>&nbsp;"]:::actionNode
        end

        subgraph PathB ["JALUR B: VIA DETAIL DATA KARYAWAN"]
            direction TB
            B0(["Data Karyawan"]):::headerNode --> B1["Master Data > Data Karyawan<br/>&nbsp;"]:::actionNode
            B1 --> B2["Cari Karyawan > Tab 'Riwayat Jabatan'<br/>&nbsp;"]:::actionNode
            B2 --> B3["Klik 'Tambah Jabatan' (Pegawai Terkunci)<br/>&nbsp;"]:::actionNode
        end
    end

    subgraph ConfigSave ["3. PARAMETER & PENYIMPANAN"]
        direction LR
        subgraph BoxParam ["Tentukan Parameter"]
            direction TB
            P1["Tipe Assignment:<br/>• Definitif (Utama) • Plh (Sementara) • Plt (Transisi)<br/>&nbsp;"]:::warningNode
            P2["Set Status Keaktifan: is_active = 1<br/>&nbsp;"]:::actionNode
            P1 --> P2
        end

        subgraph BoxExec ["Eksekusi Database"]
            direction TB
            S1["Validasi Aturan & INSERT ke tb_jabatan_assignment<br/>&nbsp;"]:::gateNode
            S2["Sinkronisasi Opsi Multi-Jabatan Saat Login<br/>&nbsp;"]:::successNode
            S3(["Assignment Aktif & Siap Digunakan"]):::finishNode
            S1 --> S2 --> S3
        end
        BoxParam --> BoxExec
    end

    BoxPaths ==> ConfigSave
`
    },
    {
        name: '12_alur_rekam_surat_masuk_eksternal',
        title: 'ALUR PEREKAMAN SURAT MASUK EKSTERNAL & DISPOSISI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph StepA ["1. PENERIMAAN FISIK & DIGITALISASI"]
        direction LR
        SM1([Terima Surat Fisik Eksternal]):::headerNode --> SM2["Petugas / Sekretaris Memindai Fisik Surat ke PDF<br/>&nbsp;"]:::actionNode
        SM2 --> SM3["Buka Menu Persuratan > Rekam Surat Masuk<br/>&nbsp;"]:::actionNode
    end

    subgraph StepB ["2. INPUT METADATA & PENERIMA"]
        direction LR
        subgraph SubMeta ["Input Metadata Asli"]
            direction TB
            SM4["Isi Data Surat Eksternal:<br/>• Asal Instansi Pengirim<br/>• Nomor Asli Surat & Tanggal Surat<br/>• Perihal & Ringkasan Dokumen<br/>&nbsp;"]:::actionNode
            SM5["Unggah Berkas Pindaian PDF Surat Asli<br/>&nbsp;"]:::actionNode
            SM4 --> SM5
        end

        subgraph SubTujuan ["Penentuan Tujuan & Agenda"]
            direction TB
            SM6["Pilih Jabatan Pimpinan / Pejabat Tujuan<br/>&nbsp;"]:::actionNode
            SM7["Sistem Mengaitkan Sekretaris Pendamping<br/>melalui Relasi tb_hirarki<br/>&nbsp;"]:::warningNode
            SM6 --> SM7
        end
        SubMeta --> SubTujuan
    end

    subgraph StepC ["3. PENERBITAN AGENDA & TRIGGER DISPOSISI"]
        direction LR
        SM8{"Simpan & Terbitkan"}:::gateNode --> SM9["Penerbitan Nomor Agenda Masuk Otomatis<br/>&nbsp;"]:::actionNode
        SM9 --> SM10["Dokumen Masuk ke Kotak Masuk Pimpinan & Sekretaris<br/>&nbsp;"]:::successNode
        SM10 --> SM11(["Memicu Alur Disposisi Berjenjang ke Bawahan"]):::finishNode
    end

    StepA ==> StepB
    StepB ==> StepC
`
    }
];

module.exports = { diagramsData, ENTERPRISE_FLOW_THEME };
