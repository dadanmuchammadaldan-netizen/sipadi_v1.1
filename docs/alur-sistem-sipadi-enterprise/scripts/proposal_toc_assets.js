
module.exports = {
    generateProposalTOC: function generateProposalTOC(offsetPage = 0) {
    // offsetPage = 0 if TOC is on Page 2 (Bab 1 starts at 3)
    // offsetPage = -1 if TOC is on Page 1 (Bab 1 starts at 2)
    const p = (n) => n + offsetPage;

    return `
<div class="toc-wrapper proposal-style">
    <div class="toc-header-bar">
        <div class="toc-main-heading">DAFTAR ISI</div>
        <div class="toc-col-label">Halaman</div>
    </div>

    <div class="toc-body">
        <!-- BAB 1 -->
        <div class="toc-line toc-bab">
            <span class="toc-text">BAB 1 &nbsp; PETA GLOBAL SISTEM & PRINSIP MULTI-ASSIGNMENT</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(3)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">1.1 Gambaran Umum & Siklus Dokumen SIPADI</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(3)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">1.2 Konsep Multi-Assignment (Definitif, Plh, Plt)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(3)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">1.3 Matriks Aktor Sistem & Wewenang</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(3)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">1.4 Flowchart Alur Global SIPADI</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(4)}</span>
        </div>

        <!-- BAB 2 -->
        <div class="toc-line toc-bab">
            <span class="toc-text">BAB 2 &nbsp; ARSITEKTUR TRANSISI ERA: 100% ASSIGNMENT</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(5)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">2.1 Karakteristik Dokumen SIPADI (Era Legacy, Hybrid, Modern SSOT)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(5)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">2.2 Strict Write Path (Penyimpanan Data Baru)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(5)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">2.3 Fallback Read Path (Data Historis)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(5)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">2.4 Kebijakan Data: Zero Database Alteration</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(6)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">2.5 Diagram Resolusi Data (Dual-Engine Read Adapter)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(6)}</span>
        </div>

        <!-- BAB 3 -->
        <div class="toc-line toc-bab">
            <span class="toc-text">BAB 3 &nbsp; ALUR MODUL REKAM (SURAT KELUAR, MEMO, SURAT TUGAS)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(7)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">3.1 Perekaman Surat Keluar (Internal & Eksternal)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(7)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">3.2 Perekaman Memorandum Elektronik</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(7)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">3.3 Perekaman Surat Tugas & Surat Masuk</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(7)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">3.4 Validasi Tujuan (Kepada), Tembusan (Jabatan Saja) & Rantai Pemeriksa</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(7)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">3.5 Activity Diagram Modul Rekam</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(8)}</span>
        </div>

        <!-- BAB 4 -->
        <div class="toc-line toc-bab">
            <span class="toc-text">BAB 4 &nbsp; ALUR MODUL KOTAK PROSES (DRAFT, PERSETUJUAN, FINALISASI)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(9)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">4.1 Tahap 1: Draft & Penataan Urutan Pemeriksa</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(9)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">4.2 Tahap 2: Persetujuan / Review Berjenjang</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(9)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code Sah)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(9)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(10)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">4.5 Sequence Diagram Kotak Proses</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(10)}</span>
        </div>

        <!-- BAB 5 -->
        <div class="toc-line toc-bab">
            <span class="toc-text">BAB 5 &nbsp; ALUR SURAT & MEMORANDUM (MASUK, TEMBUSAN, DISPOSISI)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(11)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">5.1 Distribusi ke Kotak Masuk & Tembusan</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(11)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">5.2 Manajemen Status Baca (Tracking Unread → Read)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(11)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">5.3 Rantai Disposisi Berjenjang (Instruksi & Target Jabatan)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(11)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">5.4 Flowchart Rantai Disposisi</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(12)}</span>
        </div>

        <!-- BAB 6 -->
        <div class="toc-line toc-bab">
            <span class="toc-text">BAB 6 &nbsp; ALUR MODUL ARSIP SIPADI</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(13)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(13)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">6.2 Hak Keterbacaan Dokumen (Unit Sendiri vs Korporasi)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(13)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(13)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">6.4 Flowchart Modul Arsip SIPADI</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(14)}</span>
        </div>

        <!-- BAB 7 -->
        <div class="toc-line toc-bab">
            <span class="toc-text">BAB 7 &nbsp; ALUR MODUL BATAL (SURAT KELUAR & MEMORANDUM)</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(15)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(15)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">7.2 Dampak Transaksional & Sistematis Pembatalan</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(15)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(16)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">7.4 Flowchart Tata Kelola Pembatalan Dokumen</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(17)}</span>
        </div>

        <!-- BAB 8 -->
        <div class="toc-line toc-bab">
            <span class="toc-text">BAB 8 &nbsp; CLASS DIAGRAM & MODEL ENTITY RELATIONSHIP</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(18)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">8.1 Model Inti Transaksi Surat & Memorandum</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(18)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">8.2 Model Arsitektur SSOT Jabatan</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(18)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">8.3 Model Master Organisasi & Penugasan</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(18)}</span>
        </div>
        <div class="toc-line toc-sub">
            <span class="toc-text">8.4 Entity Relationship Diagram Arsitektur SIPADI</span>
            <span class="toc-leader"></span>
            <span class="toc-num">${p(19)}</span>
        </div>
    </div>
</div>
`;
},
    proposalTOC_CSS: "\n    .toc-wrapper.proposal-style {\n        margin: 0;\n        padding: 0;\n        page-break-after: always;\n        font-family: 'Segoe UI', Arial, sans-serif;\n    }\n    .toc-header-bar {\n        display: flex;\n        justify-content: space-between;\n        align-items: flex-end;\n        border-bottom: 2px solid #0f172a;\n        padding-bottom: 6px;\n        margin-bottom: 12px;\n    }\n    .toc-main-heading {\n        font-size: 13pt;\n        font-weight: 800;\n        color: #0f172a;\n        letter-spacing: 1.5px;\n        text-transform: uppercase;\n    }\n    .toc-col-label {\n        font-size: 8.5pt;\n        font-weight: 700;\n        color: #64748b;\n        text-transform: uppercase;\n        letter-spacing: 0.5px;\n    }\n    .toc-body {\n        display: flex;\n        flex-direction: column;\n        gap: 3.5px;\n    }\n    .toc-line {\n        display: flex;\n        align-items: baseline;\n        width: 100%;\n        line-height: 1.35;\n    }\n    .toc-line.toc-bab {\n        font-size: 8.8pt;\n        font-weight: 700;\n        color: #0f172a;\n        margin-top: 6px;\n    }\n    .toc-line.toc-bab .toc-text {\n        color: #1e3a8a;\n        text-transform: uppercase;\n        letter-spacing: 0.2px;\n    }\n    .toc-line.toc-bab .toc-num {\n        font-weight: 700;\n        color: #0f172a;\n    }\n    .toc-line.toc-sub {\n        font-size: 8.2pt;\n        font-weight: 500;\n        color: #334155;\n        padding-left: 18px;\n    }\n    .toc-line.toc-sub .toc-text {\n        color: #334155;\n    }\n    .toc-text {\n        flex-shrink: 0;\n        max-width: 82%;\n        white-space: nowrap;\n        overflow: hidden;\n        text-overflow: ellipsis;\n    }\n    .toc-leader {\n        flex-grow: 1;\n        border-bottom: 1px dotted #94a3b8;\n        margin: 0 8px;\n        height: 1px;\n        position: relative;\n        top: -3px;\n    }\n    .toc-num {\n        flex-shrink: 0;\n        text-align: right;\n        min-width: 22px;\n        font-variant-numeric: tabular-nums;\n        font-size: 8.2pt;\n        color: #475569;\n    }\n\n    /* Executive Cover Page */\n    .executive-cover {\n        height: 940px;\n        display: flex;\n        flex-direction: column;\n        justify-content: space-between;\n        page-break-after: always;\n        padding: 30px 20px 20px 20px;\n        box-sizing: border-box;\n        border: 2px solid #e2e8f0;\n        border-radius: 8px;\n        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);\n    }\n    .cover-top {\n        border-bottom: 3px solid #0f172a;\n        padding-bottom: 20px;\n    }\n    .cover-company {\n        font-size: 16pt;\n        font-weight: 800;\n        color: #0f172a;\n        letter-spacing: 2px;\n        text-transform: uppercase;\n        margin-bottom: 4px;\n    }\n    .cover-unit {\n        font-size: 9.5pt;\n        font-weight: 600;\n        color: #0369a1;\n        letter-spacing: 1px;\n        text-transform: uppercase;\n    }\n    .cover-center {\n        margin: auto 0;\n        text-align: center;\n        padding: 40px 10px;\n    }\n    .cover-badge {\n        display: inline-block;\n        background: #0284c7;\n        color: #ffffff;\n        font-size: 8.5pt;\n        font-weight: 700;\n        letter-spacing: 1.5px;\n        padding: 4px 16px;\n        border-radius: 20px;\n        text-transform: uppercase;\n        margin-bottom: 20px;\n    }\n    .cover-main-title {\n        font-size: 20pt;\n        font-weight: 900;\n        color: #0f172a;\n        line-height: 1.3;\n        margin-bottom: 16px;\n        letter-spacing: 0.5px;\n    }\n    .cover-subtitle {\n        font-size: 11pt;\n        font-weight: 600;\n        color: #475569;\n        line-height: 1.5;\n        max-width: 650px;\n        margin: 0 auto;\n    }\n    .cover-bottom {\n        border-top: 1.5px solid #cbd5e1;\n        padding-top: 16px;\n    }\n    .cover-meta-grid {\n        display: grid;\n        grid-template-columns: 1fr 1fr;\n        gap: 12px;\n        font-size: 8.5pt;\n    }\n    .cover-meta-item {\n        color: #334155;\n    }\n    .cover-meta-item strong {\n        color: #0f172a;\n        display: block;\n        margin-bottom: 2px;\n    }\n"
};
