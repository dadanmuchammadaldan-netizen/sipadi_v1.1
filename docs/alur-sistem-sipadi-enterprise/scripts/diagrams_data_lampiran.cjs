const ENTERPRISE_FLOW_THEME = `
    classDef headerNode fill:#0f172a,stroke:#1e293b,stroke-width:2px,color:#ffffff,font-weight:700
    classDef gateNode fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f,font-weight:600
    classDef actionNode fill:#f0f9ff,stroke:#0284c7,stroke-width:1.5px,color:#0c4a6e,font-weight:600
    classDef successNode fill:#f0fdf4,stroke:#059669,stroke-width:1.5px,color:#065f46,font-weight:600
    classDef warningNode fill:#fffbeb,stroke:#b45309,stroke-width:1.5px,color:#92400e,font-weight:600
    classDef dangerNode fill:#fef2f2,stroke:#dc2626,stroke-width:1.5px,color:#991b1b,font-weight:600
    classDef finishNode fill:#1e3a8a,stroke:#1e40af,stroke-width:2px,color:#ffffff,font-weight:700
    classDef storeNode fill:#f8fafc,stroke:#475569,stroke-width:2px,color:#0f172a,font-weight:600
`;

const lampiranDiagramsData = [
    {
        name: '13_dfd_level_0_konteks',
        title: 'DFD LEVEL 0: DIAGRAM KONTEKS GLOBAL SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph ExternalEntitiesTop ["ENTITAS EKSTERNAL & MANAJEMEN"]
        direction LR
        ExtInstansi["Instansi Luar / Kementerian / Mitra<br/>(Kirim Surat Masuk & Terima Surat Keluar)<br/>&nbsp;"]:::headerNode
        BOD["Direksi & Pejabat Penandatangan<br/>(Otorisasi TTE & Disposisi Kebijakan)<br/>&nbsp;"]:::headerNode
    end

    System["SISTEM INFORMASI PENGARSIPAN DIGITAL<br/>(SIPADI ENTERPRISE - PT SANG HYANG SERI)<br/>Core Application: Laravel 12 & Single Source of Truth<br/>&nbsp;"]:::finishNode

    subgraph ExternalEntitiesBottom ["ENTITAS OPERASIONAL & PUBLIK"]
        direction LR
        StafUser["Staf Konseptor & Pemeriksa<br/>(Drafting, Review Paraf & Disposisi)<br/>&nbsp;"]:::actionNode
        Sekretaris["Sekretaris Pendamping<br/>(Digitalisasi Surat Masuk & Agenda)<br/>&nbsp;"]:::actionNode
        Publik["Auditor & Publik Verifikator<br/>(Scan QR Code Validasi Keaslian PDF)<br/>&nbsp;"]:::successNode
    end

    ExtInstansi -->|Fisik Surat Eksternal / PDF Asli| System
    System -->|Surat Keluar Sah Ber-QR Code| ExtInstansi

    System -->|Notifikasi Draf Siap TTE & Masuk Disposisi| BOD
    BOD -->|Persetujuan TTE Digital & Instruksi Disposisi| System

    StafUser -->|Input Form Naskah & Permohonan Paraf| System
    System -->|Distribusi Dokumen Selesai & Lembar Disposisi| StafUser

    Sekretaris -->|Input Agenda Surat Masuk & Unggah PDF| System
    System -->|"Sinkronisasi Agenda Masuk Pimpinan [tb_hirarki]"| Sekretaris

    Publik -->|Request Verifikasi URL QR Code| System
    System -->|"Response Status Keabsahan Dokumen [Sah / Batal]"| Publik
`
    },
    {
        name: '14_dfd_level_1_proses_inti',
        title: 'DFD LEVEL 1: ALIRAN DATA 5 PROSES INTI SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph P1 ["PROSES 1.0: PEREKAMAN & DRAFTING"]
        direction TB
        P1_Proc["1.0 Perekaman Naskah<br/>(Surat Keluar, Memo, Surat Masuk, Tugas)<br/>&nbsp;"]:::actionNode
    end

    subgraph P2 ["PROSES 2.0: VERIFIKASI & REVIEW"]
        direction TB
        P2_Proc["2.0 Kotak Proses Berjenjang<br/>(Pemeriksaan Paraf & Notifikasi Revisi)<br/>&nbsp;"]:::warningNode
    end

    subgraph P3 ["PROSES 3.0: PENGESAHAN & PENOMORAN"]
        direction TB
        P3_Proc["3.0 Finalisasi Sah & TTE<br/>(Generator QR SHA-256 & Nomor Otomatis)<br/>&nbsp;"]:::finishNode
    end

    subgraph P4 ["PROSES 4.0: DISTRIBUSI & DISPOSISI"]
        direction TB
        P4_Proc["4.0 Distribusi & Tindak Lanjut<br/>(Routing Inbox, Tembusan CC & Disposisi)<br/>&nbsp;"]:::actionNode
    end

    subgraph P5 ["PROSES 5.0: PENYIMPANAN & ARSIP"]
        direction TB
        P5_Proc["5.0 Repositori Arsip Statis<br/>(Penguncian Berkas & Audit Jejak Sistem)<br/>&nbsp;"]:::successNode
    end

    subgraph DataStores ["DATA STORES (DATABASE REPOSITORY)"]
        direction LR
        DS_Doc[("DS1: Transaksi Dokumen<br/>tb_surat_keluar / tb_memo / tb_surat_masuk<br/>&nbsp;")]:::storeNode
        DS_SSOT[("DS2: Relasi SSOT<br/>tb_document_recipients & actors<br/>&nbsp;")]:::storeNode
        DS_Org[("DS3: Master SDM & Jabatan<br/>tb_karyawan & tb_jabatan_assignment<br/>&nbsp;")]:::storeNode
        DS_Audit[("DS4: Jejak Audit & Arsip<br/>tb_history & tb_document_inbox<br/>&nbsp;")]:::storeNode
    end

    P1_Proc -->|Simpan Metadata & Isi Draf| DS_Doc
    P1_Proc -->|Registrasi Konseptor & Penerima| DS_SSOT
    DS_Org -.->|Validasi Jabatan Aktif| P1_Proc

    P1_Proc -->|Kirim ke Antrean Review| P2_Proc
    P2_Proc <-->|Baca & Update Status Paraf| DS_Doc
    P2_Proc -->|Catat Log Komentar Koreksi| DS_Audit

    P2_Proc -->|Disetujui Seluruh Pemeriksa| P3_Proc
    P3_Proc -->|Update Status SELESAI & Nomor Sah| DS_Doc
    P3_Proc -->|Catat Riwayat TTE Digital| DS_Audit

    P3_Proc -->|Trigger Distribusi Dokumen Sah| P4_Proc
    P4_Proc -->|Generate Record Kotak Masuk| DS_Audit
    P4_Proc <-->|Catat Rantai Disposisi Hirarki| DS_Doc

    P3_Proc -->|Arsipkan Dokumen Final| P5_Proc
    P5_Proc <-->|Query Pencarian & Unduh PDF| DS_Doc
`
    },
    {
        name: '15_dfd_level_2_kotak_proses_surat_masuk',
        title: 'DFD LEVEL 2: DEKOMPOSISI KOTAK PROSES & SURAT MASUK',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph ModulA ["SUB-PROSES 2.1 - 2.3: SIKLUS KOTAK PROSES REVIEW"]
        direction TB
        P2_1["2.1 Validasi Urutan Pemeriksa<br/>Cek sequence reviewer di tb_document_actors<br/>&nbsp;"]:::actionNode
        P2_2{"2.2 Evaluasi Naskah"}:::gateNode
        P2_3A["2.3A Catat Catatan Koreksi<br/>Update status REVISI, kembalikan ke konseptor<br/>&nbsp;"]:::dangerNode
        P2_3B["2.3B Maju ke Pemeriksa Berikutnya<br/>Update status APPROVED_BY_REVIEWER_N<br/>&nbsp;"]:::warningNode
        P2_3C["2.3C Lolos Review Menuju TTE<br/>Dokumen masuk antrean Finalisasi Dirut/Signer<br/>&nbsp;"]:::successNode

        P2_1 --> P2_2
        P2_2 -- "Perlu Koreksi" --> P2_3A
        P2_2 -- "Setuju (Ada Reviewer Lanjutan)" --> P2_3B
        P2_3B --> P2_1
        P2_2 -- "Setuju (Reviewer Terakhir)" --> P2_3C
    end

    subgraph ModulB ["SUB-PROSES 1.3: PEREKAMAN SURAT MASUK & DETEKSI HIRARKI"]
        direction TB
        SM_Input["1.3.1 Input Form Surat Masuk<br/>Nomor luar, instansi asal, tanggal surat & unggah PDF<br/>&nbsp;"]:::actionNode
        SM_Detect["1.3.2 Deteksi Otomatis Sekretaris<br/>Query tb_hirarki berdasarkan jabatan pimpinan tujuan<br/>&nbsp;"]:::actionNode
        SM_Number["1.3.3 Penerbitan Nomor Agenda Masuk<br/>GenerateNomorAgendaSuratMasuk (Format Urut / Tanggal)<br/>&nbsp;"]:::finishNode
        SM_Routing["1.3.4 Injeksi tb_document_inbox<br/>Muncul di Agenda Sekretaris & Kotak Masuk Pimpinan<br/>&nbsp;"]:::successNode

        SM_Input --> SM_Detect
        SM_Detect --> SM_Number
        SM_Number --> SM_Routing
    end
`
    },
    {
        name: '16_use_case_diagram_menyeluruh',
        title: 'USE CASE DIAGRAM: HAK AKSES & AKSI 5 AKTOR SIPADI',
        code: `flowchart LR
${ENTERPRISE_FLOW_THEME}
    subgraph Actors ["AKTOR SISTEM"]
        direction TB
        ActorUser["A1: Staf / User Biasa<br/>(Konseptor & Penerima)<br/>&nbsp;"]:::actionNode
        ActorSek["A2: Sekretaris Pendamping<br/>(Administrasi Persuratan)<br/>&nbsp;"]:::actionNode
        ActorSigner["A3: Pimpinan / Penandatangan<br/>(BOD / BOD-1 / Reviewer)<br/>&nbsp;"]:::headerNode
        ActorBackdate["A4: PIC Backdate<br/>(Pengendali Nomor Lampau)<br/>&nbsp;"]:::warningNode
        ActorAdmin["A5: Superadmin IT<br/>(Tata Kelola Sistem & Master)<br/>&nbsp;"]:::dangerNode
    end

    subgraph UseCases ["USE CASES SISTEM INFORMASI PENGARSIPAN DIGITAL"]
        direction TB
        UC_Draft["UC1: Rekam Draf (Surat / Memo / Tugas)<br/>&nbsp;"]:::actionNode
        UC_Review["UC2: Verifikasi & Paraf Berjenjang<br/>&nbsp;"]:::actionNode
        UC_TTE["UC3: Eksekusi TTE Digital QR Code Sah<br/>&nbsp;"]:::finishNode
        UC_SuratMasuk["UC4: Rekam Surat Masuk & Scan PDF<br/>&nbsp;"]:::actionNode
        UC_Disposisi["UC5: Kelola Lembar Disposisi Berjenjang<br/>&nbsp;"]:::actionNode
        UC_Arsip["UC6: Cari & Unduh Berkas Arsip PDF Sah<br/>&nbsp;"]:::successNode
        UC_Backdate["UC7: Alokasi & Kontrol Kuota Backdate<br/>&nbsp;"]:::warningNode
        UC_Master["UC8: Kelola Master SDM & Assignment Jabatan<br/>&nbsp;"]:::dangerNode
        UC_Batal["UC9: Otorisasi Pembatalan Dokumen Terbit (Void)<br/>&nbsp;"]:::dangerNode
    end

    ActorUser --> UC_Draft
    ActorUser --> UC_Disposisi
    ActorUser --> UC_Arsip

    ActorSek --> UC_SuratMasuk
    ActorSek --> UC_Draft
    ActorSek --> UC_Arsip

    ActorSigner --> UC_Review
    ActorSigner --> UC_TTE
    ActorSigner --> UC_Disposisi
    ActorSigner --> UC_Arsip

    ActorBackdate --> UC_Backdate

    ActorAdmin --> UC_Master
    ActorAdmin --> UC_Batal
    ActorAdmin --> UC_Arsip
`
    },
    {
        name: '17_flowchart_keputusan_kotak_proses',
        title: 'FLOWCHART KEPUTUSAN KOTAK PROSES (DECISION TREE)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    StartNode(["Konseptor Kirim Naskah"]):::headerNode --> CheckBackdate{"Pakai Kuota Backdate?"}:::gateNode
    
    CheckBackdate -- "Ya" --> ValidateQuota["Validasi & Potong Kuota Backdate<br/>(tb_nomor_surat_terpakai)<br/>&nbsp;"]:::warningNode
    CheckBackdate -- "Tidak" --> SetDraftStatus["Status: SUBMITTED (Masuk Antrean Review)<br/>&nbsp;"]:::actionNode
    ValidateQuota --> SetDraftStatus

    SetDraftStatus --> ReviewLoop["Pemeriksa Membuka Tab 'Menunggu Persetujuan'<br/>&nbsp;"]:::actionNode
    ReviewLoop --> DecisionPemeriksa{"Keputusan Pemeriksa?"}:::gateNode

    DecisionPemeriksa -- "REVISI / KOREKSI" --> ReturnToMaker["Input Catatan Koreksi<br/>Status kembali ke DRAFT / REVISI<br/>Dokumen kembali ke Konseptor<br/>&nbsp;"]:::dangerNode
    ReturnToMaker --> KonseptorPerbaiki["Konseptor Perbaiki Naskah & Kirim Ulang<br/>&nbsp;"]:::actionNode
    KonseptorPerbaiki --> SetDraftStatus

    DecisionPemeriksa -- "TOLAK (REJECT)" --> RejectDoc["Status: BATAL (Ditolak Total)<br/>Naskah dihentikan & Kuota dibebaskan<br/>&nbsp;"]:::dangerNode

    DecisionPemeriksa -- "SETUJU / PARAF" --> CheckNextReviewer{"Masih Ada Pemeriksa Berikutnya?"}:::gateNode
    CheckNextReviewer -- "Ya" --> NextReviewer["Maju ke Antrean Pemeriksa Tingkat Lebih Tinggi<br/>(Berdasarkan urutan sequence)<br/>&nbsp;"]:::actionNode
    NextReviewer --> ReviewLoop

    CheckNextReviewer -- "Tidak (Final Review)" --> QueueSigner["Dokumen Masuk Tab 'Finalisasi' Pejabat Penandatangan<br/>(Direktur Utama / Pimpinan Unit)<br/>&nbsp;"]:::warningNode
    QueueSigner --> DecisionSigner{"Otorisasi TTE Sah?"}:::gateNode

    DecisionSigner -- "Kembalikan" --> ReturnToMaker
    DecisionSigner -- "Tanda Tangan (Setuju)" --> GenerateSah["Generate QR Code TTE (SHA-256)<br/>+ Terbitkan Nomor Dokumen Sah Otomatis<br/>Status: SELESAI<br/>&nbsp;"]:::finishNode

    GenerateSah --> DistributeDoc["Distribusi Otomatis ke Kotak Masuk Penerima (TO & CC)<br/>+ Arsipkan Dokumen Permanen<br/>&nbsp;"]:::successNode
`
    },
    {
        name: '18_alur_integritas_hash_dan_qr_tte',
        title: 'FLOWCHART INTEGRITAS HASH SHA-256 & VERIFIKASI QR CODE TTE',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph SigningProcess ["FASE 1: PEMBANGKITAN TTE & PENYEMATAN QR CODE"]
        direction TB
        DocFinal["Naskah Disetujui Penandatangan<br/>(Dokumen Final + Metadata Sah)<br/>&nbsp;"]:::actionNode
        BuildPayload["Ekstraksi Metadata Integritas:<br/>Nomor Surat, Tanggal Sah, ID Penandatangan & Timestamp<br/>&nbsp;"]:::actionNode
        HashCalc["Komputasi Hash Kriptografis:<br/>SHA-256 (Payload + Naskah Content)<br/>&nbsp;"]:::warningNode
        GenerateQR["Generate Image QR Code Resmi:<br/>Menyimpan URL Publik Verifikasi Dokumen SIPADI<br/>&nbsp;"]:::finishNode
        StampPDF["Penyematan QR Code & Watermark Sah pada File PDF<br/>(Dokumen Terkunci / Read-Only Immutability)<br/>&nbsp;"]:::successNode

        DocFinal --> BuildPayload
        DocFinal --> HashCalc
        BuildPayload --> HashCalc
        HashCalc --> GenerateQR
        GenerateQR --> StampPDF
    end

    subgraph VerificationProcess ["FASE 2: VERIFIKASI PUBLIK / AUDITOR (SCAN QR SMARTPHONE)"]
        direction TB
        ScanQR["Auditor / Pihak Luar Scan QR Code pada Berkas PDF<br/>&nbsp;"]:::actionNode
        OpenEndpoint["Browser Membuka URL Endpoint Verifikasi Publik SIPADI<br/>&nbsp;"]:::actionNode
        QueryDB["Sistem Melakukan Query Pencarian Data Dokumen<br/>Berdasarkan Token Enkripsi & UUID Dokumen<br/>&nbsp;"]:::actionNode
        CheckStatus{"Evaluasi Status Dokumen"}:::gateNode

        StatusValid["Tampilan Hijau: DOKUMEN RESMI & SAH TERDAFTAR<br/>Menampilkan nomor, perihal, penandatangan & tanggal terbit<br/>&nbsp;"]:::successNode
        StatusVoid["Tampilan Kuning: DOKUMEN TELAH DIBATALKAN (VOID)<br/>Menampilkan tanggal pembatalan & nomor berita acara<br/>&nbsp;"]:::warningNode
        StatusNotFound["Tampilan Merah: DOKUMEN TIDAK VALID / PALSU<br/>Hash dokumen tidak cocok atau token tidak terdaftar<br/>&nbsp;"]:::dangerNode

        ScanQR --> OpenEndpoint
        OpenEndpoint --> QueryDB
        QueryDB --> CheckStatus
        CheckStatus -- "Status: SELESAI" --> StatusValid
        CheckStatus -- "Status: BATAL_SAH" --> StatusVoid
        CheckStatus -- "Data Tidak Ada" --> StatusNotFound
    end

    StampPDF -.->|Dokumen Beredar| ScanQR
`
    },
    {
        name: '19_drd_physical_erd_database',
        title: 'DRD: PHYSICAL ENTITY RELATIONSHIP DIAGRAM DATABASE SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph MasterTables ["TABEL MASTER SDM & ORGANISASI"]
        direction LR
        tb_karyawan["tb_karyawan<br/>PK: id<br/>nik, nama, email, status_aktif<br/>&nbsp;"]:::storeNode
        tb_jabatan["tb_jabatan<br/>PK: id<br/>kode_jabatan, nama_jabatan, id_direktorat<br/>&nbsp;"]:::storeNode
        tb_jabatan_assignment["tb_jabatan_assignment<br/>PK: id<br/>FK: id_karyawan, id_jabatan<br/>type (Definitif, Plh, Plt), is_active<br/>&nbsp;"]:::finishNode
        tb_hirarki["tb_hirarki<br/>PK: id<br/>FK: id_atas, id_bawah (tb_jabatan)<br/>role_pendamping (Sekretaris)<br/>&nbsp;"]:::storeNode

        tb_karyawan -->|1:N| tb_jabatan_assignment
        tb_jabatan -->|1:N| tb_jabatan_assignment
        tb_jabatan -->|1:N| tb_hirarki
    end

    subgraph TransactionTables ["TABEL TRANSAKSI PERSURATAN"]
        direction TB
        tb_surat_keluar["tb_surat_keluar<br/>PK: id<br/>nomor_surat, perihal, tanggal_surat, status<br/>FK: id_assignment_maker, id_assignment_signer<br/>&nbsp;"]:::actionNode
        tb_memo["tb_memo<br/>PK: id<br/>nomor_memo, perihal, sifat_surat, status<br/>FK: id_assignment_maker, id_assignment_signer<br/>&nbsp;"]:::actionNode
        tb_surat_masuk["tb_surat_masuk<br/>PK: id<br/>nomor_agenda, nomor_asli_surat, asal_instansi<br/>FK: id_assignment_tujuan<br/>&nbsp;"]:::actionNode
        tb_disposisi["tb_disposisi<br/>PK: id<br/>FK: id_surat_masuk, id_memo, id_disposisi_parent<br/>FK: id_assignment_pengirim, id_assignment_penerima<br/>instruksi, catatan, status_tindak_lanjut<br/>&nbsp;"]:::warningNode

        tb_surat_masuk -->|1:N| tb_disposisi
        tb_memo -->|1:N| tb_disposisi
        tb_disposisi -->|"1:N Hierarki Berjenjang"| tb_disposisi
    end

    subgraph RelationalSSOT ["TABEL RELASIONAL POLIMORFIK (SSOT)"]
        direction LR
        tb_document_recipients["tb_document_recipients<br/>PK: id<br/>document_type, document_id<br/>FK: assignment_id<br/>type (TO / CC), sequence<br/>&nbsp;"]:::successNode
        tb_document_actors["tb_document_actors<br/>PK: id<br/>document_type, document_id<br/>FK: assignment_id<br/>role (MAKER, REVIEWER, SIGNER), sequence, status<br/>&nbsp;"]:::successNode
        tb_document_inbox["tb_document_inbox<br/>PK: id<br/>document_type, document_id<br/>FK: assignment_id<br/>folder (INBOX, CC), is_read, read_at<br/>&nbsp;"]:::successNode
        tb_history["tb_history<br/>PK: id<br/>document_type, document_id<br/>FK: user_id, assignment_id<br/>action, notes, created_at<br/>&nbsp;"]:::storeNode

        tb_surat_keluar -->|Polymorphic| tb_document_recipients
        tb_memo -->|Polymorphic| tb_document_recipients
        tb_surat_keluar -->|Polymorphic| tb_document_actors
        tb_memo -->|Polymorphic| tb_document_actors
        tb_surat_keluar -->|Polymorphic| tb_document_inbox
        tb_memo -->|Polymorphic| tb_document_inbox
        tb_surat_masuk -->|Polymorphic| tb_document_inbox
    end

    tb_jabatan_assignment -->|1:N Relasi Kunci| tb_document_recipients
    tb_jabatan_assignment -->|1:N Relasi Kunci| tb_document_actors
    tb_jabatan_assignment -->|1:N Relasi Kunci| tb_document_inbox
`
    },
    {
        name: '20_uml_class_diagram_domain_models',
        title: 'UML CLASS DIAGRAM: DOMAIN MODELS & RELASI ELOQUENT LARAVEL',
        code: `classDiagram
    direction TB
    class Karyawan {
        +int id
        +string nik
        +string nama
        +string email
        +bool status_aktif
        +assignments() HasMany
    }

    class Jabatan {
        +int id
        +string kode_jabatan
        +string nama_jabatan
        +int id_direktorat
        +assignments() HasMany
        +bawahan() HasMany
        +atasan() HasMany
    }

    class JabatanAssignment {
        +int id
        +int id_karyawan
        +int id_jabatan
        +string type
        +bool is_active
        +karyawan() BelongsTo
        +jabatan() BelongsTo
        +recipients() HasMany
        +actors() HasMany
        +inboxes() HasMany
    }

    class SuratKeluar {
        +int id
        +string nomor_surat
        +string perihal
        +date tanggal_surat
        +string status
        +int id_assignment_maker
        +int id_assignment_signer
        +recipients() MorphMany
        +actors() MorphMany
        +inbox() MorphMany
        +histories() MorphMany
    }

    class Memo {
        +int id
        +string nomor_memo
        +string perihal
        +string sifat_surat
        +string status
        +int id_assignment_maker
        +int id_assignment_signer
        +recipients() MorphMany
        +actors() MorphMany
        +inbox() MorphMany
        +disposisi() HasMany
    }

    class SuratMasuk {
        +int id
        +string nomor_agenda
        +string nomor_asli_surat
        +string asal_instansi
        +string file_pdf
        +int id_assignment_tujuan
        +inbox() MorphMany
        +disposisi() HasMany
    }

    class DocumentRecipient {
        +int id
        +string document_type
        +int document_id
        +int assignment_id
        +string type
        +int sequence
        +document() MorphTo
        +assignment() BelongsTo
    }

    class DocumentActor {
        +int id
        +string document_type
        +int document_id
        +int assignment_id
        +string role
        +int sequence
        +string status
        +document() MorphTo
        +assignment() BelongsTo
    }

    class DocumentInbox {
        +int id
        +string document_type
        +int document_id
        +int assignment_id
        +string folder
        +bool is_read
        +timestamp read_at
        +document() MorphTo
        +assignment() BelongsTo
    }

    Karyawan "1" --> "*" JabatanAssignment : hasMany
    Jabatan "1" --> "*" JabatanAssignment : hasMany
    JabatanAssignment "1" --> "*" DocumentRecipient : hasMany
    JabatanAssignment "1" --> "*" DocumentActor : hasMany
    JabatanAssignment "1" --> "*" DocumentInbox : hasMany

    SuratKeluar "1" --> "*" DocumentRecipient : morphMany
    SuratKeluar "1" --> "*" DocumentActor : morphMany
    SuratKeluar "1" --> "*" DocumentInbox : morphMany

    Memo "1" --> "*" DocumentRecipient : morphMany
    Memo "1" --> "*" DocumentActor : morphMany
    Memo "1" --> "*" DocumentInbox : morphMany

    SuratMasuk "1" --> "*" DocumentInbox : morphMany
`
    },
    {
        name: '21_uml_class_diagram_services_controllers',
        title: 'UML CLASS DIAGRAM: SERVICE, ACTION & CONTROLLER ARCHITECTURE',
        code: `classDiagram
    direction TB
    class RekamSuratKeluarController {
        +store(Request request) Response
        +update(Request request, int id) Response
        +submitToKotakProses(int id) Response
    }

    class RekamMemorandumController {
        +store(Request request) Response
        +update(Request request, int id) Response
        +submitToKotakProses(int id) Response
    }

    class KotakProsesController {
        +index(string tab) View
        +approve(int id) JsonResponse
        +requestRevision(int id, string note) JsonResponse
        +reject(int id, string reason) JsonResponse
        +signAndFinalize(int id) JsonResponse
    }

    class NomorDokumenService {
        +generateNomorSurat(SuratKeluar doc) string
        +generateNomorMemo(Memo doc) string
        +generateNomorAgenda(SuratMasuk doc) string
        +claimBackdateQuota(int assignmentId, date date) string
        +rollbackQuota(int quotaId) bool
    }

    class QrCodeTteService {
        +buildPayload(Model doc, JabatanAssignment signer) string
        +calculateHash(string payload) string
        +generateQrSvg(string token) string
        +stampPdf(string pdfPath, string qrSvg) string
        +verifyToken(string token) array
    }

    class DualEngineResolutionService {
        +resolveRecipients(Model doc) Collection
        +resolveActors(Model doc) Collection
        +isModernSsot(Model doc) bool
        +fallbackLegacyRecipients(Model doc) Collection
    }

    class DocumentWorkflowService {
        +transitionToReview(Model doc) void
        +advanceToNextReviewer(Model doc) void
        +revertToDraft(Model doc, string note) void
        +distributeToInboxes(Model doc) void
    }

    RekamSuratKeluarController --> NomorDokumenService : calls
    RekamSuratKeluarController --> DualEngineResolutionService : calls
    RekamSuratKeluarController --> DocumentWorkflowService : calls

    RekamMemorandumController --> NomorDokumenService : calls
    RekamMemorandumController --> DocumentWorkflowService : calls

    KotakProsesController --> DocumentWorkflowService : calls
    KotakProsesController --> QrCodeTteService : calls
    KotakProsesController --> NomorDokumenService : calls
`
    },
    {
        name: '22_topologi_infrastruktur_sipadi',
        title: 'TOPOLOGI INFRASTRUKTUR & DEPLOYMENT ENVIRONMENT SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph ClientLayer ["1. CLIENT ACCESS LAYER"]
        direction LR
        PC["Desktop PC / Workstation Kantor<br/>(Aplikasi Browser Web: Chrome / Edge)<br/>&nbsp;"]:::actionNode
        Mobile["Smartphone / Tablet Mobile<br/>(Verifikasi QR Code TTE & Cek Memo Masuk)<br/>&nbsp;"]:::actionNode
    end

    subgraph NetworkGate ["2. NETWORK & SECURITY GATEWAY"]
        direction TB
        FW["Firewall Korporat & SSL/TLS Termination<br/>(HTTPS Port 443 / WAF Protection)<br/>&nbsp;"]:::headerNode
        Nginx["Reverse Proxy & Web Server Nginx<br/>(Load Balancer & Static Asset Cache)<br/>&nbsp;"]:::actionNode
        FW --> Nginx
    end

    subgraph AppLayer ["3. APPLICATION SERVER LAYER"]
        direction TB
        PHP["PHP-FPM 8.2+ Enterprise Runtime<br/>(Laravel 12 Core Framework)<br/>• Session Guard Multi-Assignment<br/>• Eloquent ORM & Dual-Engine Adapter<br/>• PDF Generator Engine (DomPDF / Snappy)<br/>&nbsp;"]:::finishNode
    end

    subgraph DataStorageLayer ["4. STORAGE & DATABASE CLUSTER"]
        direction LR
        MySQL[("MySQL Relational Database Server<br/>• Master-Slave Replication<br/>• InnoDB ACID Compliance<br/>• UTF8mb4 Persuratan Support<br/>&nbsp;")]:::storeNode
        Storage[("Encrypted File Repository<br/>• Direktori Storage Naskah PDF<br/>• Berkas Pemindaian Surat Masuk<br/>• Lampiran Digital & Audit Log<br/>&nbsp;")]:::storeNode
    end

    PC -->|HTTPS Requests| FW
    Mobile -->|HTTPS Scan & Mobile Web| FW
    Nginx -->|FastCGI Protocol| PHP
    PHP <-->|SQL Queries / PDO| MySQL
    PHP <-->|Read / Write Berkas PDF| Storage
`
    }
];

module.exports = { lampiranDiagramsData };
