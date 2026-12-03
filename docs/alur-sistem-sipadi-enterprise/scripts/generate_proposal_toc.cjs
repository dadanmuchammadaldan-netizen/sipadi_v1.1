const fs = require('fs');
const { execSync } = require('child_process');
const path = require('path');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const scriptsDir = path.join(baseDir, 'scripts');

// Build modern proposal/skripsi TOC HTML
function generateProposalTOC(offsetPage = 0) {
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
}

// CSS for Proposal/Skripsi Style Table of Contents
const proposalTOC_CSS = `
    .toc-wrapper.proposal-style {
        margin: 0;
        padding: 0;
        page-break-after: always;
        font-family: 'Segoe UI', Arial, sans-serif;
    }
    .toc-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 6px;
        margin-bottom: 12px;
    }
    .toc-main-heading {
        font-size: 13pt;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }
    .toc-col-label {
        font-size: 8.5pt;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .toc-body {
        display: flex;
        flex-direction: column;
        gap: 3.5px;
    }
    .toc-line {
        display: flex;
        align-items: baseline;
        width: 100%;
        line-height: 1.35;
    }
    .toc-line.toc-bab {
        font-size: 8.8pt;
        font-weight: 700;
        color: #0f172a;
        margin-top: 6px;
    }
    .toc-line.toc-bab .toc-text {
        color: #1e3a8a;
        text-transform: uppercase;
        letter-spacing: 0.2px;
    }
    .toc-line.toc-bab .toc-num {
        font-weight: 700;
        color: #0f172a;
    }
    .toc-line.toc-sub {
        font-size: 8.2pt;
        font-weight: 500;
        color: #334155;
        padding-left: 18px;
    }
    .toc-line.toc-sub .toc-text {
        color: #334155;
    }
    .toc-text {
        flex-shrink: 0;
        max-width: 82%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .toc-leader {
        flex-grow: 1;
        border-bottom: 1px dotted #94a3b8;
        margin: 0 8px;
        height: 1px;
        position: relative;
        top: -3px;
    }
    .toc-num {
        flex-shrink: 0;
        text-align: right;
        min-width: 22px;
        font-variant-numeric: tabular-nums;
        font-size: 8.2pt;
        color: #475569;
    }

    /* Executive Cover Page */
    .executive-cover {
        height: 940px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        page-break-after: always;
        padding: 30px 20px 20px 20px;
        box-sizing: border-box;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    }
    .cover-top {
        border-bottom: 3px solid #0f172a;
        padding-bottom: 20px;
    }
    .cover-company {
        font-size: 16pt;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 4px;
    }
    .cover-unit {
        font-size: 9.5pt;
        font-weight: 600;
        color: #0369a1;
        letter-spacing: 1px;
        text-transform: uppercase;
    }
    .cover-center {
        margin: auto 0;
        text-align: center;
        padding: 40px 10px;
    }
    .cover-badge {
        display: inline-block;
        background: #0284c7;
        color: #ffffff;
        font-size: 8.5pt;
        font-weight: 700;
        letter-spacing: 1.5px;
        padding: 4px 16px;
        border-radius: 20px;
        text-transform: uppercase;
        margin-bottom: 20px;
    }
    .cover-main-title {
        font-size: 20pt;
        font-weight: 900;
        color: #0f172a;
        line-height: 1.3;
        margin-bottom: 16px;
        letter-spacing: 0.5px;
    }
    .cover-subtitle {
        font-size: 11pt;
        font-weight: 600;
        color: #475569;
        line-height: 1.5;
        max-width: 650px;
        margin: 0 auto;
    }
    .cover-bottom {
        border-top: 1.5px solid #cbd5e1;
        padding-top: 16px;
    }
    .cover-meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        font-size: 8.5pt;
    }
    .cover-meta-item {
        color: #334155;
    }
    .cover-meta-item strong {
        color: #0f172a;
        display: block;
        margin-bottom: 2px;
    }
`;

fs.writeFileSync(path.join(scriptsDir, 'proposal_toc_assets.js'), `
module.exports = {
    generateProposalTOC: ${generateProposalTOC.toString()},
    proposalTOC_CSS: ${JSON.stringify(proposalTOC_CSS)}
};
`, 'utf8');

console.log('Saved proposal TOC assets.');
