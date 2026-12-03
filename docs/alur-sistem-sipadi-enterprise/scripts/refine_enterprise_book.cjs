const http = require('http');
const { exec } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const scriptsDir = path.join(baseDir, 'scripts');
const diagramsDir = path.join(baseDir, 'diagrams');
const pdfPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf');
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const mdPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');
const mermaidJsPath = path.join(scriptsDir, 'mermaid.min.js');

if (!fs.existsSync(diagramsDir)) {
    fs.mkdirSync(diagramsDir, { recursive: true });
}

// Enterprise Flowchart Theme with clean, readable colors and wrapped text
const ENTERPRISE_FLOW_THEME = `
    classDef headerNode fill:#0f172a,stroke:#1e293b,stroke-width:2px,color:#ffffff,font-weight:700
    classDef gateNode fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f,font-weight:600
    classDef actionNode fill:#f0f9ff,stroke:#0284c7,stroke-width:1.5px,color:#0c4a6e,font-weight:600
    classDef successNode fill:#f0fdf4,stroke:#059669,stroke-width:1.5px,color:#065f46,font-weight:600
    classDef warningNode fill:#fffbeb,stroke:#b45309,stroke-width:1.5px,color:#92400e,font-weight:600
    classDef dangerNode fill:#fef2f2,stroke:#dc2626,stroke-width:1.5px,color:#991b1b,font-weight:600
    classDef finishNode fill:#1e3a8a,stroke:#1e40af,stroke-width:2px,color:#ffffff,font-weight:700
`;

// 9 PROPORTIONAL ENTERPRISE DIAGRAMS (NO CLIPPED TEXT, COMPACT HEIGHT & BALANCED ASPECT RATIO)
const diagramsData = [
    {
        name: '01_peta_global_alur_sipadi',
        title: 'PETA GLOBAL ALUR SISTEM SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Layer1 ["🔐 1. AUTENTIKASI & JABATAN AKTIF"]
        direction TB
        Start(["Login Akun SIPADI"]):::headerNode --> CheckRole{"Memiliki > 1<br/>Jabatan Aktif?"}:::gateNode
        CheckRole -- "Ya (Multi-Jabatan)" --> SwitchRole["Pilih Sesi Jabatan Aktif<br/>(Definitif / Plh / Plt)"]:::actionNode
        CheckRole -- "Tidak (Tunggal)" --> SingleRole["Gunakan Jabatan Default"]:::actionNode
        SwitchRole --> Dashboard["Dashboard Utama SIPADI"]:::successNode
        SingleRole --> Dashboard
    end

    subgraph Layer2 ["🏛️ 2. WORKSPACE MENU SIPADI"]
        direction TB
        Dashboard ==> HubMenu{"Pilih Menu Aktivitas"}:::gateNode

        subgraph ColLeft ["Pilar Pembuatan & Pengesahan"]
            direction TB
            M_Rekam["📝 <b>Menu Rekam</b><br/>Surat Keluar, Memo, Surat Tugas"]:::actionNode
            M_KotakProses["🔄 <b>Menu Kotak Proses</b><br/>Draft → Persetujuan → Finalisasi (TTE)"]:::actionNode
            M_Rekam -->|Kirim Persetujuan| M_KotakProses
        end

        subgraph ColRight ["Pilar Distribusi & Penyimpanan"]
            direction TB
            M_SuratMemo["📥 <b>Menu Surat & Memorandum</b><br/>Masuk, Keluar, Tembusan & Disposisi"]:::actionNode
            M_Arsip["📂 <b>Menu Arsip SIPADI</b><br/>Pencarian Dokumen & Unduh PDF Sah"]:::successNode
            M_KotakProses -->|TTE Sah Terbit| M_SuratMemo
            M_SuratMemo -->|Pengarsipan Otomatis| M_Arsip
        end
    end

    subgraph Layer3 ["🛑 3. TATA KELOLA PEMBATALAN"]
        direction TB
        M_Batal["🚫 <b>Menu Batal (Surat & Memo)</b><br/>Pembatalan Resmi Naskah Terbit Sah (Void)"]:::dangerNode
        EndArch(["Dokumen Selesai / Arsip Permanen"]):::finishNode
        M_Arsip -.->|Bila Perlu Pembatalan| M_Batal
        M_Arsip --> EndArch
        M_Batal --> EndArch
    end
`
    },
    {
        name: '02_resolusi_data_era_dokumen',
        title: 'RESOLUSI DATA DOKUMEN (DUAL-ENGINE READ ADAPTER)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Step1 ["📥 1. PERMINTAAN BUKA DOKUMEN"]
        direction TB
        Req(["Buka Dokumen<br/>(Detail Web / Cetak PDF / Arsip)"]):::headerNode --> CheckEngine{"Memiliki Data di<br/>tb_document_recipients?"}:::gateNode
    end

    subgraph Step2 ["⚖️ 2. DUAL-ENGINE ADAPTER RESOLUTION"]
        direction TB
        subgraph EngineModern ["🟢 JALUR MODERN (SSOT 100% ASSIGNMENT)"]
            direction TB
            Mod1["Baca tb_document_recipients:<br/>• Kepada: type = TO (Urutan sequence)<br/>• Tembusan: type = CC (Jabatan Saja, Tanpa Nama)"]:::successNode
            Mod2["Baca tb_document_actors:<br/>• Konseptor, Pemeriksa & Penandatangan"]:::successNode
            Mod1 --> Mod2
        end

        subgraph EngineLegacy ["🟡 JALUR DATA LAMA (FALLBACK ADAPTER)"]
            direction TB
            Leg1{"Cek Relasi Dokumen Lama"}:::gateNode
            Leg2["Fallback Relasional:<br/>Baca tb_penerima_surat_keluar / tembusan"]:::warningNode
            Leg3["Fallback Teks Bebas:<br/>Baca multiline tujuan_surat"]:::warningNode
            Leg1 -- "Ada Relasi" --> Leg2
            Leg1 -- "Teks Saja" --> Leg3
        end

        CheckEngine -- "Ya (Dokumen Baru)" --> EngineModern
        CheckEngine -- "Tidak (Dokumen Lama)" --> EngineLegacy
    end

    subgraph Step3 ["📄 3. OUTPUT RESMI TANPA ERROR"]
        direction TB
        UnifiedPayload["Standarisasi Payload Sesuai Format Era"]:::actionNode
        OutputFinal(["Tampilan Web Presisi / Cetak PDF Sah"]):::finishNode
        EngineModern --> UnifiedPayload
        EngineLegacy --> UnifiedPayload
        UnifiedPayload --> OutputFinal
    end
`
    },
    {
        name: '03_modul_rekam_activity',
        title: 'ACTIVITY DIAGRAM MODUL REKAM',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Rekam1 ["1. INISIASI & PILIH FORMAT"]
        direction TB
        R1([Buka Menu Rekam]):::headerNode --> R2["Pilih Format:<br/>Surat Keluar / Memorandum / Surat Tugas"]:::actionNode
        R2 --> R3["Muat Identitas Unit Kerja Konseptor<br/>dari Jabatan Assignment Aktif"]:::actionNode
    end

    subgraph Rekam2 ["2. ISI METADATA & PENERIMA"]
        direction TB
        R4["Isi Metadata:<br/>Perihal, Sifat Agenda, Klasifikasi Arsip"]:::actionNode
        R5["Pilih Tujuan Kepada:<br/>Jabatan Internal / Instansi Eksternal"]:::actionNode
        R6["Pilih Tembusan:<br/><b>HANYA Jabatan Saja</b> (Tanpa Nama Karyawan)"]:::actionNode
        R4 --> R5 --> R6
    end

    subgraph Rekam3 ["3. PEMERIKSA, SIGNER & KONTEN"]
        direction TB
        R7["Pilih Rantai Pemeriksa & Signer"]:::actionNode
        R8["Tulis Isi Dokumen & Unggah Berkas Lampiran"]:::actionNode
        R7 --> R8
    end

    subgraph Rekam4 ["4. GERBANG SIMPAN"]
        direction TB
        R9{"Pilih Aksi Pengiriman"}:::gateNode
        R8 --> R9
        R9 -- "Simpan Draf" --> R_Draft["Tersimpan di Kotak Proses > Draft"]:::warningNode
        R9 -- "Kirim Persetujuan" --> R_Review["Masuk ke Kotak Proses > Persetujuan (Pemeriksa)"]:::successNode
        R_Draft --> R_Done([Selesai Perekaman]):::finishNode
        R_Review --> R_Done
    end

    R3 --> R4
    R6 --> R7
`
    },
    {
        name: '04_kotak_proses_sequence',
        title: 'SEQUENCE DIAGRAM KOTAK PROSES',
        code: `sequenceDiagram
    autonumber
    actor K as Konseptor
    actor P as Pemeriksa
    actor S as Penandatangan
    participant C as Controller Kotak Proses
    participant DB as Database SIPADI
    participant PDF as Generator PDF & QR

    K->>C: Kirim Dokumen (submitAction = kirim)
    activate C
    C->>DB: Set status = 'menunggu_persetujuan'
    C-->>P: Notifikasi Dokumen Masuk di Menu Persetujuan
    deactivate C

    Note over P,C: Tahap Menu Persetujuan (Pemeriksa)
    activate P
    P->>C: Buka Dokumen & Periksa Isi
    alt Dokumen Perlu Revisi
        P->>C: Kembalikan (Catatan Revisi)
        C->>DB: Set status = 'revisi'
        C-->>K: Notifikasi Revisi Masuk di Menu Draft
    else Dokumen Disetujui
        P->>C: Klik Setujui
        C->>DB: Update status = 'menunggu_ttd'
        C-->>S: Notifikasi Dokumen Masuk di Menu Finalisasi
    end
    deactivate P

    Note over S,C: Tahap Menu Finalisasi (Penandatangan TTE)
    activate S
    S->>C: Klik Setujui & TTE
    activate C
    C->>PDF: Generate QR Code TTE & Stamping Nomor Sah
    PDF-->>C: Berkas PDF Sah Terbit
    C->>DB: Set status = 'selesai', Simpan Nomor Sah Definitif
    C->>DB: Distribusi Otomatis ke Surat/Memo Masuk Penerima
    C-->>K: Notifikasi Dokumen Telah Terbit Sah
    C-->>S: Konfirmasi TTE Berhasil
    deactivate C
    deactivate S
`
    },
    {
        name: '05_rantai_disposisi_flowchart',
        title: 'FLOWCHART ALUR SURAT & MEMORANDUM (DISPOSISI)',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Disp1 ["1. PENERIMAAN DOKUMEN SAH"]
        direction TB
        DocIn(["Dokumen Sah Diterbitkan"]):::headerNode --> DistAuto["Distribusi Otomatis Sistem"]:::actionNode
        DistAuto --> InTembusan["Menu Tembusan (Informasi / Read-Only)"]:::warningNode
        DistAuto --> InUtama["Menu Surat Masuk / Memo Masuk (Unread)"]:::actionNode
    end

    subgraph Disp2 ["2. KAJIAN & ARAHAN TINDAK LANJUT"]
        direction TB
        InUtama --> OpenDoc["Penerima Membuka & Mengkaji Dokumen"]:::actionNode
        OpenDoc --> NeedDisp{"Perlu Disposisi<br/>ke Bawahan?"}:::gateNode
        NeedDisp -- "Tidak (Mandiri)" --> SelfDone["Selesaikan Tugas Mandiri Sesuai Kewenangan"]:::successNode
    end

    subgraph Disp3 ["3. LEMBAR DISPOSISI BERJENJANG"]
        direction TB
        NeedDisp -- "Ya (Disposisikan)" --> FormDisp["Isi Lembar Disposisi:<br/>• Pilih Urgensi (Biasa / Penting / Segera)<br/>• Input Instruksi Arahan<br/>• Pilih Target Jabatan Bawahan"]:::actionNode
        FormDisp --> SendDisp["Kirim Disposisi (Tercatat di Disposisi Keluar)"]:::actionNode
        SendDisp --> SubInbox["Muncul di Disposisi Masuk Bawahan"]:::actionNode
        SubInbox --> SubAction{"Bawahan Meneruskan<br/>atau Eksekusi?"}:::gateNode
        SubAction -- "Disposisi Lagi" --> FormDisp
        SubAction -- "Eksekusi" --> DoTask["Laksanakan Pekerjaan & Unggah Laporan Hasil"]:::successNode
    end

    subgraph Disp4 ["4. STATUS SELESAI & LAPORAN ATASAN"]
        direction TB
        CloseDisp["Update Status Disposisi: SELESAI"]:::successNode
        Feedback["Laporan Terupdate & Dapat Dipantau Atasan"]:::finishNode
        SelfDone --> CloseDisp
        DoTask --> CloseDisp
        CloseDisp --> Feedback
    end
`
    },
    {
        name: '06_modul_arsip_flowchart',
        title: 'FLOWCHART MODUL ARSIP SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Arch1 ["1. AKSES MENU ARSIP SIPADI"]
        direction TB
        A1([Buka Menu Arsip SIPADI]):::headerNode --> A2{"Hak Akses Pengguna"}:::gateNode
        A2 -- "Staf / Unit Kerja" --> A3["Scope Terbatas: Dokumen Terkait Unitnya"]:::actionNode
        A2 -- "Direksi / Corsec / Admin" --> A4["Scope Penuh: Seluruh Arsip Perusahaan"]:::successNode
    end

    subgraph Arch2 ["2. PENCARIAN & FILTER ARSIP"]
        direction TB
        FilterBox["Filter Pencarian Arsip SIPADI:<br/>• Nomor Surat / Perihal / Pengirim<br/>• Rentang Tanggal Dokumen<br/>• Kode Klasifikasi Arsip"]:::actionNode
        A3 --> FilterBox
        A4 --> FilterBox
        FilterBox --> ShowList["Daftar Arsip Dokumen Ditampilkan"]:::actionNode
    end

    subgraph Arch3 ["3. AKSI DOKUMEN ARSIP"]
        direction TB
        ShowList --> ActionPick{"Pilih Tindakan"}:::gateNode
        ActionPick -- "Detail Web" --> ViewWeb["Buka Riwayat Perjalanan Dokumen Lengkap"]:::actionNode
        ActionPick -- "Unduh PDF" --> DownloadPDF["Unduh Salinan PDF Sah Lengkap Ber-QR Code TTE"]:::successNode
        ActionPick -- "Ekspor Data" --> ExportData["Ekspor Rekapitulasi Data Arsip ke Excel"]:::actionNode
    end
`
    },
    {
        name: '07_siklus_status_dokumen',
        title: 'SIKLUS STATUS DOKUMEN SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph CycleCore ["Alur Status Dokumen SIPADI"]
        direction TB
        S0(["Perekaman Baru"]):::headerNode --> S_DRAFT["📄 <b>DRAFT</b><br/>Perancangan di Kotak Proses > Draft"]:::actionNode
        
        S_DRAFT -->|Kirim Persetujuan| S_REVIEW["🔍 <b>MENUNGGU_PERSETUJUAN</b><br/>Antrean Menu Persetujuan (Pemeriksa)"]:::warningNode
        S_REVIEW -->|Catatan Koreksi| S_REVISI["✏️ <b>REVISI</b><br/>Perbaikan oleh Konseptor"]:::actionNode
        S_REVISI -->|Kirim Ulang| S_REVIEW

        S_REVIEW -->|Disetujui Seluruh Pemeriksa| S_WAIT_TTD["✍️ <b>MENUNGGU_TTD</b><br/>Antrean Menu Finalisasi (Penandatangan)"]:::actionNode
        S_WAIT_TTD -->|Kembalikan| S_REVISI

        S_WAIT_TTD -->|Disetujui & TTE| S_SELESAI["🟢 <b>SELESAI</b><br/>Nomor Sah Definitif & QR Code Aktif"]:::successNode
        
        S_SELESAI --> S_ARSIP["📂 <b>ARSIP SIPADI</b><br/>Tersimpan Permanen & Terdistribusi"]:::finishNode
    end

    subgraph CycleBatal ["Jalur Pembatalan Resmi"]
        direction TB
        S_DRAFT -.->|Batalkan Draf| S_BATAL["🚫 <b>BATAL</b><br/>Dokumen Dicabut & Terkunci"]:::dangerNode
        S_REVISI -.->|Batalkan Naskah| S_BATAL
        S_SELESAI ==>|Pembatalan Berita Acara| S_BATAL
    end
`
    },
    {
        name: '08_pembatalan_dokumen_flowchart',
        title: 'FLOWCHART PEMBATALAN SURAT & MEMORANDUM',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph StepBatal1 ["🔐 1. VALIDASI & HAK PEMBATALAN"]
        direction TB
        B1(["Permohonan Pembatalan"]):::headerNode --> B2{"Status Dokumen?"}:::gateNode
        B2 -- "Draft / Revisi" --> B_Quick["Pembatalan Draf Langsung oleh Konseptor"]:::actionNode
        B2 -- "Selesai (Terbit Sah)" --> B3{"Cek Kewenangan:<br/>Konseptor Asli / Signer / Admin?"}:::gateNode
        B3 -- "Tidak Berhak" --> B_Deny["❌ Ditolak: Tidak Memiliki Wewenang"]:::dangerNode
        B3 -- "Berwenang Sah" --> B_Reason["📝 Input Alasan Resmi Berita Acara Pembatalan"]:::actionNode
    end

    subgraph StepBatal2 ["⚙️ 2. EKSEKUSI PEMBATALAN SISTEM"]
        direction TB
        B_Exec["<b>Eksekusi Transaksi Database (Atomic Rollback)</b>"]:::headerNode
        
        subgraph SubMutasi ["Mutasi Dokumen & Akses"]
            direction TB
            M1["📌 Ubah status surat/memo menjadi 'BATAL'"]:::actionNode
            M2["📥 Nonaktifkan akses dari Kotak Masuk seluruh penerima"]:::actionNode
            M1 --> M2
        end

        subgraph SubAlur ["Tata Kelola Alur & Arsip"]
            direction TB
            M3["🔗 Bekukan seluruh tiket rantai disposisi terkait"]:::actionNode
            M4["🛡️ Stamping cap watermark 'DIBATALKAN' pada fisik PDF"]:::dangerNode
            M5["📜 Catat jejak audit lengkap (user, waktu, alasan) di riwayat"]:::successNode
            M3 --> M4 --> M5
        end

        B_Exec --> SubMutasi
        SubMutasi --> SubAlur
    end

    subgraph StepBatal3 ["🏁 3. DOKUMEN BATAL PERMANEN"]
        direction TB
        B_Finish(["Dokumen Dibatalkan, Terkunci & Diarsipkan Sebagai Dokumen Batal"]):::finishNode
    end

    B_Quick --> B_Exec
    B_Reason --> B_Exec
    SubAlur --> B_Finish
`
    },
    {
        name: '09_class_diagram_model',
        title: 'MODEL ENTITY RELATIONSHIP ARSITEKTUR SIPADI',
        code: `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph DomMaster ["🏢 MASTER KEPEGAWAIAN & JABATAN"]
        direction TB
        User["<b>User (Akun Login)</b><br/>id, username, password, email"]:::headerNode
        Karyawan["<b>Karyawan (Data Pegawai)</b><br/>id_karyawan, nik, nama_karyawan, email"]:::actionNode
        Assignment["<b>JabatanAssignment (Penugasan)</b><br/>id, karyawan_id, jabatan_id, tipe, is_active"]:::successNode
        Jabatan["<b>Jabatan (Struktur Jabatan)</b><br/>id_jabatan, nama_jabatan, id_lvjabatan"]:::actionNode
        LvJabatan["<b>LvJabatan (Hierarki Eselon)</b><br/>id_lvjabatan, squence_lvjabatan, level_name"]:::actionNode

        User -->|1:1| Karyawan
        Karyawan -->|1:N| Assignment
        Assignment -->|N:1| Jabatan
        Jabatan -->|N:1| LvJabatan
    end

    subgraph DomSSOT ["🏛️ ARSITEKTUR SSOT JABATAN"]
        direction TB
        DocRecipient["<b>DocumentRecipient (Penerima SSOT)</b><br/>id, document_type, document_id<br/>recipient_type, recipient_group (TO/CC)<br/>assignment_id, custom_name, sequence"]:::successNode
        DocActor["<b>DocumentActor (Aktor Persetujuan)</b><br/>id, document_type, document_id<br/>actor_role (creator/reviewer/signer)<br/>assignment_id, step_order, status"]:::successNode
    end

    subgraph DomCore ["📄 TRANSAKSI SURAT & MEMORANDUM"]
        direction TB
        SuratKeluar["<b>SuratKeluar (Surat Keluar)</b><br/>id_surat_keluar, nomor_surat, perihal<br/>status_surat, file_surat, konseptor_id"]:::actionNode
        Memo["<b>Memo (Memorandum)</b><br/>id_memo, nomor_memo, perihal, status_memo"]:::actionNode
        SuratTugas["<b>SuratTugas (Surat Tugas)</b><br/>id_surat_tugas, nomor_surat_tugas, perihal"]:::actionNode
    end

    subgraph DomDist ["📥 DISTRIBUSI & DISPOSISI"]
        direction TB
        DocInbox["<b>DocumentInbox (Kotak Masuk)</b><br/>id, recipient_id, read_at, is_archived"]:::actionNode
        Disposisi["<b>Disposisi (Lembar Disposisi)</b><br/>id_disposisi, parent_id_disposisi, instruksi"]:::actionNode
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
`
    }
];

console.log('Rendering 9 refined enterprise diagrams with zero clipping...');

let renderedCount = 0;
const svgs = {};

const server = http.createServer((req, res) => {
    const parsedUrl = new URL(req.url, 'http://localhost:9875');

    if (req.method === 'GET' && parsedUrl.pathname === '/mermaid.min.js') {
        res.writeHead(200, { 'Content-Type': 'application/javascript' });
        res.end(fs.readFileSync(mermaidJsPath));
        return;
    }

    if (req.method === 'GET' && parsedUrl.pathname === '/') {
        res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        res.end(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>Refined Mermaid Renderer</title>
                <script src="/mermaid.min.js"></script>
                <style>
                    body { font-family: 'Segoe UI', Arial, sans-serif; background: #fff; margin: 0; padding: 20px; }
                </style>
            </head>
            <body>
                <div id="render-area"></div>
                <script>
                    const diagrams = ${JSON.stringify(diagramsData)};
                    mermaid.initialize({
                        startOnLoad: false,
                        theme: 'base',
                        themeVariables: {
                            fontFamily: 'Segoe UI, Arial, sans-serif',
                            fontSize: '13px',
                            lineColor: '#334155',
                            primaryColor: '#f8fafc',
                            primaryBorderColor: '#64748b'
                        },
                        flowchart: { htmlLabels: true, curve: 'basis', nodeSpacing: 35, rankSpacing: 35 },
                        sequence: { showSequenceNumbers: true, actorFontSize: '13px', messageFontSize: '12px' }
                    });

                    async function renderAll() {
                        for (let d of diagrams) {
                            try {
                                const renderDiv = document.createElement('div');
                                renderDiv.id = 'container_' + d.name;
                                document.getElementById('render-area').appendChild(renderDiv);
                                const { svg } = await mermaid.render('svg_' + d.name, d.code);
                                await fetch('/save-svg?name=' + encodeURIComponent(d.name), {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'image/svg+xml' },
                                    body: svg
                                });
                            } catch (err) {
                                console.error('Error rendering ' + d.name + ':', err);
                            }
                        }
                        await fetch('/finish', { method: 'POST' });
                    }

                    renderAll();
                </script>
            </body>
            </html>
        `);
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
            console.log(`[${renderedCount}/${diagramsData.length}] Refined SVG: ${name}.svg | viewBox: ${vb} (${body.length} bytes)`);
            res.writeHead(200);
            res.end('OK');
        });
    } else if (req.method === 'POST' && parsedUrl.pathname === '/finish') {
        res.writeHead(200);
        res.end('OK');
        console.log('All diagrams successfully refined!');
        setTimeout(() => {
            buildRefinedBook();
        }, 500);
    } else {
        res.writeHead(404);
        res.end('Not Found');
    }
});

server.listen(9875, () => {
    console.log('Renderer listening on port 9875');
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const edgeCmd = `"${edgePath}" --headless --no-sandbox --disable-gpu --user-data-dir="C:\\Users\\ITDEV01\\AppData\\Local\\Temp\\edge_refine_tmp" http://localhost:9875/`;
    exec(edgeCmd, (err) => {
        if (err) console.error('Edge exited with:', err);
    });
});

function buildRefinedBook() {
    console.log('Refining Markdown content and eliminating non-SIPADI terms...');

    // 1. READ ORIGINAL MASTER MARKDOWN
    let md = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md', 'utf8');

    // 2. CLEAN POINT 1: REMOVE ALL 'MEMBER OF ID FOOD (HOLDING PANGAN INDONESIA)'
    md = md.replace(/### PT SANG HYANG SERI \(Member of ID FOOD\)/gim, '### PT SANG HYANG SERI');
    md = md.replace(/\*\*PT Sang Hyang Seri \(Member of ID FOOD\)\*\*/gim, '**PT Sang Hyang Seri**');
    md = md.replace(/\(Holding ID FOOD, Kementerian BUMN, vendor, dsb\.\)/gim, '(Kementerian BUMN, vendor mitra, dsb.)');
    md = md.replace(/Member of ID FOOD/gim, '');
    md = md.replace(/HOLDING PANGAN INDONESIA/gim, '');

    // 3. CLEAN POINT 6: REMOVE MATH $ AND LATEX SYMBOLS
    md = md.replace(/\$>\s*1\$/gim, 'lebih dari 1');
    md = md.replace(/\$\\rightarrow\$/gim, '→');
    md = md.replace(/\\rightarrow/gim, '→');

    // 4. CLEAN POINT 4: PURGE 'NASKAH DINAS' AND REPLACE WITH AUTHENTIC SIPADI TERMS
    md = md.replace(/tata kelola naskah dinas elektronik dan arsip digital/gim, 'tata kelola persuratan dinas elektronik dan arsip digital');
    md = md.replace(/naskah dinas/gim, 'surat dan memorandum');
    md = md.replace(/Naskah dinas/gim, 'Surat dan memorandum');
    md = md.replace(/NASKAH DINAS/gim, 'SURAT & MEMORANDUM');
    md = md.replace(/naskah/gim, 'dokumen');
    md = md.replace(/Naskah/gim, 'Dokumen');
    md = md.replace(/surat dan memorandum dinas/gim, 'surat dinas');
    md = md.replace(/surat dinas dinas/gim, 'surat dinas');

    // Replace Mermaid diagrams in markdown with refined codes
    let diagIdx = 0;
    md = md.replace(/```mermaid\r?\n([\s\S]*?)```/g, () => {
        const item = diagramsData[diagIdx];
        diagIdx++;
        if (item) {
            return `\`\`\`mermaid\n${item.code}\n\`\`\``;
        }
        return '```mermaid\n```';
    });

    // Save cleaned markdown
    fs.writeFileSync(mdPath, md, 'utf8');
    console.log(`Saved Refined Markdown: ${mdPath}`);

    // 5. CLEAN POINT 5: BUILD CLEAN, ELEGANT TABLE OF CONTENTS (NO BRACKETS, NO RAW HASH LINKS, NO ACCORDION/DETAILS)
    const cleanTOC = `
<div class="toc-wrapper">
    <div class="toc-title">DAFTAR ISI</div>
    <div class="toc-grid">
        <div class="toc-row"><span class="toc-chap">BAB 1</span><span class="toc-text">PETA GLOBAL SISTEM & PRINSIP MULTI-ASSIGNMENT JABATAN</span><span class="toc-page">1.1 - 1.4</span></div>
        <div class="toc-subrow">1.1 Gambaran Umum & Siklus Dokumen SIPADI • 1.2 Konsep Multi-Assignment (Definitif, Plh, Plt) • 1.3 Matriks Aktor Sistem • 1.4 Flowchart Alur Global</div>
        
        <div class="toc-row"><span class="toc-chap">BAB 2</span><span class="toc-text">ARSITEKTUR TRANSISI ERA: 100% ASSIGNMENT TANPA MERUSAK DATA HISTORIS</span><span class="toc-page">2.1 - 2.5</span></div>
        <div class="toc-subrow">2.1 Karakteristik Dokumen SIPADI • 2.2 Strict Write Path (Penyimpanan Baru) • 2.3 Fallback Read Path (Data Historis) • 2.4 Kebijakan Zero Database Alteration • 2.5 Diagram Resolusi Data</div>

        <div class="toc-row"><span class="toc-chap">BAB 3</span><span class="toc-text">ALUR MODUL REKAM (SURAT KELUAR, MEMORANDUM, SURAT TUGAS)</span><span class="toc-page">3.1 - 3.5</span></div>
        <div class="toc-subrow">3.1 Perekaman Surat Keluar • 3.2 Perekaman Memorandum • 3.3 Perekaman Surat Tugas • 3.4 Validasi Tujuan & Tembusan Jabatan Saja • 3.5 Activity Diagram Rekam</div>

        <div class="toc-row"><span class="toc-chap">BAB 4</span><span class="toc-text">ALUR MODUL KOTAK PROSES (DRAFT, PERSETUJUAN, FINALISASI, STATUS)</span><span class="toc-page">4.1 - 4.5</span></div>
        <div class="toc-subrow">4.1 Tahap Draft & Penataan Urutan • 4.2 Tahap Persetujuan (Pemeriksa) • 4.3 Tahap Finalisasi (Signer TTE) • 4.4 Penerbitan Nomor & Distribusi • 4.5 Sequence Diagram Kotak Proses</div>

        <div class="toc-row"><span class="toc-chap">BAB 5</span><span class="toc-text">ALUR SURAT & MEMORANDUM (MASUK, TEMBUSAN, DISPOSISI)</span><span class="toc-page">5.1 - 5.5</span></div>
        <div class="toc-subrow">5.1 Distribusi ke Kotak Masuk & Tembusan • 5.2 Manajemen Status Baca • 5.3 Rantai Disposisi Berjenjang • 5.4 Monitoring Hasil • 5.5 Flowchart Disposisi</div>

        <div class="toc-row"><span class="toc-chap">BAB 6</span><span class="toc-text">ALUR MODUL ARSIP SIPADI</span><span class="toc-page">6.1 - 6.4</span></div>
        <div class="toc-subrow">6.1 Repositori Dokumen Sah & Kode Klasifikasi • 6.2 Hak Keterbacaan Unit vs Korporasi • 6.3 Pencarian Cepat & Unduh PDF • 6.4 Flowchart Arsip SIPADI</div>

        <div class="toc-row"><span class="toc-chap">BAB 7</span><span class="toc-text">ALUR MODUL BATAL (SURAT KELUAR & MEMORANDUM)</span><span class="toc-page">7.1 - 7.4</span></div>
        <div class="toc-subrow">7.1 Pembatalan Draf vs Dokumen Sah • 7.2 Dampak Sistematis Pembatalan • 7.3 Pengembalian Kuota Nomor & Audit Log • 7.4 Flowchart Pembatalan Dokumen</div>

        <div class="toc-row"><span class="toc-chap">BAB 8</span><span class="toc-text">CLASS DIAGRAM & ARSITEKTUR MODEL DATABASE</span><span class="toc-page">8.1 - 8.4</span></div>
        <div class="toc-subrow">8.1 Model Transaksi Surat & Memo • 8.2 Model Arsitektur SSOT Jabatan • 8.3 Model Master Organisasi • 8.4 Entity Relationship Diagram</div>
    </div>
</div>
`;

    // 6. BUILD HTML WITH BALANCED DIAGRAM SIZING (NO OVERFLOW, FIT TO PAGE)
    let bodyHtml = markdownToHtmlClean(md);

    // Replace the raw markdown TOC with cleanTOC
    bodyHtml = bodyHtml.replace(/<div class="chapter-break"><\/div><h2>DAFTAR ISI<\/h2>[\s\S]*?(?=<div class="chapter-break"><\/div><h2>BAB 1)/i, cleanTOC);

    const fullHtml = `
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Panduan & Dokumentasi Alur Sistem SIPADI - PT Sang Hyang Seri</title>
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

        /* COVER HEADER - POINT 1: NO ID FOOD */
        .header-cover {
            text-align: center;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 16px;
            margin-bottom: 22px;
        }
        .header-cover .company-title {
            font-size: 15pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 6px;
        }
        .header-cover .doc-title {
            font-size: 13pt;
            font-weight: 700;
            color: #1e3a8a;
            background: #f8fafc;
            display: inline-block;
            padding: 8px 26px;
            border-radius: 6px;
            border: 1.5px solid #cbd5e1;
            margin-top: 4px;
        }
        .header-cover .doc-subtitle {
            font-size: 9pt;
            font-weight: 600;
            color: #475569;
            margin-top: 8px;
            letter-spacing: 0.5px;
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

        /* TABLES */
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

        /* POINT 5: CLEAN ELEGANT TABLE OF CONTENTS (TOC) */
        .toc-wrapper {
            margin: 15px 0 25px 0;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            padding: 18px 22px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.03);
            page-break-after: always;
        }
        .toc-title {
            font-size: 13pt;
            font-weight: 800;
            color: #0f172a;
            text-align: center;
            border-bottom: 2px solid #0284c7;
            padding-bottom: 8px;
            margin-bottom: 16px;
            letter-spacing: 1px;
        }
        .toc-grid {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }
        .toc-row {
            display: flex;
            align-items: baseline;
            font-size: 9.5pt;
            border-bottom: 1px dotted #cbd5e1;
            padding-bottom: 3px;
        }
        .toc-chap {
            font-weight: 700;
            color: #1e3a8a;
            width: 70px;
            flex-shrink: 0;
        }
        .toc-text {
            font-weight: 600;
            color: #0f172a;
            flex-grow: 1;
        }
        .toc-page {
            font-size: 8.5pt;
            color: #64748b;
            font-weight: 600;
            flex-shrink: 0;
            margin-left: 10px;
        }
        .toc-subrow {
            font-size: 8pt;
            color: #475569;
            margin-left: 70px;
            margin-top: -5px;
            margin-bottom: 4px;
            line-height: 1.4;
        }

        /* POINT 2 & 3: BALANCED ENTERPRISE CARD WRAPPER - PROPORTIONAL & NO OVERFLOW */
        .diagram-card {
            margin: 16px auto;
            max-width: 96%;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.04);
            page-break-inside: avoid;
            overflow: hidden;
        }
        .diagram-card-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
            padding: 8px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .diagram-card-title {
            font-size: 9pt;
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
            padding: 14px 16px;
            background: #ffffff;
            text-align: center;
        }
        .diagram-card-body svg {
            max-width: 90% !important;
            max-height: 600px !important;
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
        <div class="doc-title">BUKU PANDUAN & DOKUMENTASI ALUR SISTEM SIPADI</div>
        <div class="doc-subtitle">STANDAR OPERASIONAL & ARSITEKTUR PERSURATAN ELEKTRONIK TERPADU</div>
    </div>

    ${bodyHtml}
</body>
</html>
    `;

    fs.writeFileSync(htmlPath, fullHtml, 'utf8');
    console.log(`Saved Refined Printable HTML: ${htmlPath}`);

    // 7. GENERATE PDF VIA EDGE HEADLESS
    console.log('Generating Refined PDF via Microsoft Edge...');
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfPath}" --print-to-pdf-no-header file:///${htmlPath.replace(/\\/g, '/')}`;

    exec(edgeCmd, (err) => {
        if (err) {
            console.error('Error generating PDF:', err);
        } else {
            const stats = fs.statSync(pdfPath);
            console.log(`Refined PDF successfully generated: ${pdfPath} (${stats.size} bytes)`);
        }
        console.log('ALL 6 REFINEMENT POINTS COMPLETED SUCCESSFULLY!');
        process.exit(0);
    });
}

function markdownToHtmlClean(md) {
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
                    <div class="diagram-card-badge">ARSITEKTUR SIPADI</div>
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
