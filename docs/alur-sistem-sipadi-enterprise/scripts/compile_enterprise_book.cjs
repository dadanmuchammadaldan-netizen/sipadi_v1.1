const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const scriptsDir = path.join(baseDir, 'scripts');
const diagramsDir = path.join(baseDir, 'diagrams');
const assetsDir = path.join(baseDir, 'assets');
const pdfPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf');
const docPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.doc');
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const mdPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');

console.log('--- 1. LOADING LOGOS & ALL 22 DIAGRAMS ---');
const logoDanantaraBase64 = fs.readFileSync(path.join(assetsDir, 'logo_danantara_indonesia.png')).toString('base64');
const logoSHSBase64 = fs.readFileSync(path.join(assetsDir, 'logo_sang_hyang_seri_persero.png')).toString('base64');

const allDiagramFiles = [
    // Bab 1 - Bab 8 (Diagram 1 to 12)
    { idx: 1, name: '01_peta_global_alur_sipadi', title: 'PETA GLOBAL ALUR SISTEM SIPADI' },
    { idx: 2, name: '10_alur_aktivitas_aktor_sipadi', title: 'ALUR AKTIVITAS & PERAN AKTOR SISTEM SIPADI' },
    { idx: 3, name: '11_alur_penambahan_assignment_jabatan', title: 'ALUR PENAMBAHAN ASSIGNMENT JABATAN (DUAL-ENTRY PATH)' },
    { idx: 4, name: '02_resolusi_data_era_dokumen', title: 'RESOLUSI DATA DOKUMEN (DUAL-ENGINE READ ADAPTER)' },
    { idx: 5, name: '12_alur_rekam_surat_masuk_eksternal', title: 'ALUR PEREKAMAN SURAT MASUK EKSTERNAL & DISPOSISI' },
    { idx: 6, name: '03_modul_rekam_activity', title: 'ACTIVITY DIAGRAM MODUL REKAM' },
    { idx: 7, name: '04_kotak_proses_sequence', title: 'SEQUENCE DIAGRAM KOTAK PROSES' },
    { idx: 8, name: '05_rantai_disposisi_flowchart', title: 'FLOWCHART ALUR SURAT & MEMORANDUM (DISPOSISI)' },
    { idx: 9, name: '06_modul_arsip_flowchart', title: 'FLOWCHART MODUL ARSIP SIPADI' },
    { idx: 10, name: '07_siklus_status_dokumen', title: 'SIKLUS STATUS DOKUMEN SIPADI' },
    { idx: 11, name: '08_pembatalan_dokumen_flowchart', title: 'FLOWCHART PEMBATALAN SURAT & MEMORANDUM' },
    { idx: 12, name: '09_class_diagram_model', title: 'MODEL ENTITY RELATIONSHIP ARSITEKTUR SIPADI' },

    // Lampiran A (Diagram 13 to 22)
    { idx: 13, name: '13_dfd_level_0_konteks', title: 'DFD LEVEL 0: DIAGRAM KONTEKS GLOBAL SIPADI' },
    { idx: 14, name: '14_dfd_level_1_proses_inti', title: 'DFD LEVEL 1: ALIRAN DATA 5 PROSES INTI SIPADI' },
    { idx: 15, name: '15_dfd_level_2_kotak_proses_surat_masuk', title: 'DFD LEVEL 2: DEKOMPOSISI KOTAK PROSES & SURAT MASUK' },
    { idx: 16, name: '16_use_case_diagram_menyeluruh', title: 'USE CASE DIAGRAM: HAK AKSES & AKSI 5 AKTOR SIPADI' },
    { idx: 17, name: '17_flowchart_keputusan_kotak_proses', title: 'FLOWCHART KEPUTUSAN KOTAK PROSES (DECISION TREE)' },
    { idx: 18, name: '18_alur_integritas_hash_dan_qr_tte', title: 'FLOWCHART INTEGRITAS HASH SHA-256 & VERIFIKASI QR CODE TTE' },
    { idx: 19, name: '19_drd_physical_erd_database', title: 'DRD: PHYSICAL ENTITY RELATIONSHIP DIAGRAM DATABASE SIPADI' },
    { idx: 20, name: '20_uml_class_diagram_domain_models', title: 'UML CLASS DIAGRAM: DOMAIN MODELS & RELASI ELOQUENT LARAVEL' },
    { idx: 21, name: '21_uml_class_diagram_services_controllers', title: 'UML CLASS DIAGRAM: SERVICE, ACTION & CONTROLLER ARCHITECTURE' },
    { idx: 22, name: '22_topologi_infrastruktur_sipadi', title: 'TOPOLOGI INFRASTRUKTUR & DEPLOYMENT ENVIRONMENT SIPADI' }
];

const svgs = {};
allDiagramFiles.forEach(d => {
    const fPath = path.join(diagramsDir, `${d.name}.svg`);
    if (fs.existsSync(fPath)) {
        svgs[d.name] = fs.readFileSync(fPath, 'utf8');
    } else {
        console.warn(`Warning: SVG not found: ${fPath}`);
    }
});

console.log('--- 2. READING MASTER ENTERPRISE MARKDOWN ---');
let md = fs.readFileSync(mdPath, 'utf8');

// Purity checks
const dinasCountInMd = (md.match(/\bdinas\b/gi) || []).length;
console.log(`Purity check -> 'dinas' occurrences in MD: ${dinasCountInMd}`);

// 3. EXECUTIVE CANVA COVER (PAGE 1)
const canvaCoverHtml = `
<div class="canva-cover-page">
    <div class="cover-top-blue">
        <div class="bg-circle-1"></div>
        <div class="bg-circle-2"></div>

        <div class="cover-header-row">
            <div class="logo-capsule">
                <img class="logo-img-danantara" src="data:image/png;base64,${logoDanantaraBase64}" alt="Danantara Indonesia" />
                <div class="logo-divider"></div>
                <img class="logo-img-shs" src="data:image/png;base64,${logoSHSBase64}" alt="PT Sang Hyang Seri" />
            </div>
            <div class="cover-edition">EDISI NOVEMBER 2026</div>
        </div>

        <div class="cover-hero-content">
            <div class="cover-badge-top">BUKU PANDUAN & DOKUMENTASI ALUR SISTEM</div>
            <div class="cover-sipadi-title">SIPADI<span class="sipadi-dot">.</span></div>
            <div class="cover-sipadi-sub">Sistem Informasi Pengarsipan Digital</div>
            <div class="cover-sipadi-desc">
                Panduan komprehensif tata kelola persuratan elektronik, alur aktor, perekaman surat masuk dan memorandum, kotak proses berjenjang, penandatanganan elektronik, repositori arsip digital terpadu, serta manual referensi teknis rekayasa sistem.
            </div>
        </div>
    </div>

    <div class="cover-stripe-green"></div>

    <div class="cover-bottom-white">
        <div class="cakupan-title-wrap">
            <div class="cakupan-title">CAKUPAN DOKUMENTASI ENTERPRISE</div>
        </div>

        <div class="cakupan-grid">
            <div class="cakupan-card">
                <div class="cakupan-card-num">01</div>
                <div class="cakupan-card-title">Aktor & Assignment</div>
                <div class="cakupan-card-desc">User Biasa, Sekretaris, PIC Backdate, Superadmin & Dual-Entry Path</div>
            </div>

            <div class="cakupan-card">
                <div class="cakupan-card-num">02</div>
                <div class="cakupan-card-title">Surat Masuk & Memo</div>
                <div class="cakupan-card-desc">Digitalisasi surat eksternal, agenda otomatis, dan tata kelola memorandum</div>
            </div>

            <div class="cakupan-card">
                <div class="cakupan-card-num">03</div>
                <div class="cakupan-card-title">Kotak Proses & TTE</div>
                <div class="cakupan-card-desc">Review berjenjang, otorisasi tanda tangan QR Code, dan penomoran sah</div>
            </div>

            <div class="cakupan-card">
                <div class="cakupan-card-num">04</div>
                <div class="cakupan-card-title">Technical Bible</div>
                <div class="cakupan-card-desc">22 Diagram Lengkap, Query SQL Kritis, Laporan Bug, dan Sesi QnA</div>
            </div>
        </div>

        <div class="cover-footer">
            <div class="footer-team">Disusun oleh Tim Information Technology</div>
            <div class="footer-shs">PT Sang Hyang Seri (Persero)</div>
        </div>
    </div>
</div>
`;

function buildTableOfContents(pageMap) {
    return `
<div class="toc-page-container">
    <div class="toc-header-bar">
        <div class="toc-main-heading">DAFTAR ISI</div>
        <div class="toc-col-label">Halaman</div>
    </div>

    <div class="toc-list">
        <!-- BAB 1 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 1 &nbsp; PETA GLOBAL SISTEM, MULTI-ASSIGNMENT & TATA KELOLA AKTOR</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab1 || 3}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.1 Gambaran Umum & Siklus Dokumen SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab1 || 3}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.2 Konsep Multi-Assignment (Definitif, Plh, Plt)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab1 || 3}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.3 Matriks Aktor Sistem & Wewenang</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab1 || 3}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.4 Flowchart Alur Global SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab1_4 || 4}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.5 Alur Aktivitas & Peran Aktor SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab1_5 || 5}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.6 Tata Kelola Pembuatan & Penambahan Assignment Jabatan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab1_6 || 6}</span>
        </div>

        <!-- BAB 2 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 2 &nbsp; ARSITEKTUR TRANSISI ERA: 100% ASSIGNMENT</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab2 || 8}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.1 Karakteristik Dokumen SIPADI (Era Legacy, Hybrid, Modern SSOT)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab2 || 8}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab2 || 8}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab2 || 8}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.4 Kebijakan Data: Zero Database Alteration & Proteksi Arsip</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab2_4 || 9}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.5 Diagram Resolusi Data (Dual-Engine Read Adapter)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab2_5 || 9}</span>
        </div>

        <!-- BAB 3 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 3 &nbsp; ALUR MODUL REKAM (SURAT KELUAR, MEMO, SURAT MASUK & TUGAS)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab3 || 10}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.1 Perekaman Surat Keluar (Internal & Eksternal)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab3 || 10}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.2 Perekaman Memorandum Elektronik (Tata Kelola Mandiri & Kode MM)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab3 || 10}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.3 Perekaman Surat Masuk Eksternal (Scan PDF, Sekretariat & Agenda)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab3_3 || 11}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.4 Perekaman Surat Tugas</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab3_4 || 12}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.5 Validasi Tujuan (Kepada), Tembusan (Jabatan Saja) & Rantai Pemeriksa</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab3_5 || 12}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.6 Activity Diagram Modul Rekam</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab3_6 || 12}</span>
        </div>

        <!-- BAB 4 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 4 &nbsp; ALUR MODUL KOTAK PROSES (DRAFT, PERSETUJUAN, FINALISASI)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab4 || 13}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.1 Tahap 1: Draft & Penataan Urutan Pemeriksa (Surat Keluar vs Memo)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab4 || 13}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab4 || 13}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code Sah)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab4_3 || 14}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab4_4 || 14}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.5 Sequence Diagram Kotak Proses</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab4_5 || 14}</span>
        </div>

        <!-- BAB 5 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 5 &nbsp; ALUR SURAT & MEMORANDUM (MASUK, TEMBUSAN, DISPOSISI)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab5 || 15}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.1 Distribusi Otomatis ke Kotak Masuk & Tembusan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab5 || 15}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.2 Manajemen Status Baca (Tracking Unread ke Read)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab5 || 15}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.3 Rantai Disposisi Berjenjang (Instruksi & Target Jabatan)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab5_3 || 15}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.4 Flowchart Alur Distribusi & Disposisi</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab5_4 || 16}</span>
        </div>

        <!-- BAB 6 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 6 &nbsp; ALUR MODUL ARSIP SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab6 || 17}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab6 || 17}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.2 Hak Keterbacaan Dokumen (Unit Kerja vs Korporasi)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab6 || 17}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab6 || 17}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.4 Flowchart Modul Arsip SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab6_4 || 18}</span>
        </div>

        <!-- BAB 7 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 7 &nbsp; ALUR MODUL BATAL (SURAT KELUAR & MEMORANDUM)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab7 || 19}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab7 || 19}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.2 Dampak Transaksional & Sistematis Pembatalan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab7 || 19}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab7_3 || 20}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.4 Siklus Status Dokumen SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab7_4 || 20}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.5 Flowchart Tata Kelola Pembatalan Dokumen</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab7_5 || 21}</span>
        </div>

        <!-- BAB 8 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 8 &nbsp; CLASS DIAGRAM & MODEL ENTITY RELATIONSHIP</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab8 || 22}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.1 Model Inti Transaksi Surat, Memo & Surat Masuk</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab8 || 22}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.2 Model Arsitektur SSOT Jabatan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab8 || 22}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.3 Model Master Organisasi & Penugasan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab8 || 22}</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.4 Entity Relationship Diagram Arsitektur SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.bab8_4 || 23}</span>
        </div>

        <!-- PENUTUP & LAMPIRAN -->
        <div class="toc-item toc-appendix">
            <span class="toc-title">PENUTUP: Komitmen Tata Kelola Digital & Integritas Dokumen</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.penutup || 24}</span>
        </div>
        <div class="toc-item toc-appendix">
            <span class="toc-title">LAMPIRAN A: Suplemen 10 Diagram Rekayasa Sistem (DFD, Use Case, DRD, Class, Topologi)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.lampiran_a || 25}</span>
        </div>
        <div class="toc-item toc-appendix">
            <span class="toc-title">LAMPIRAN B: Panduan Logika Bisnis & Katalog Query SQL Kritis (DBA / Audit)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.lampiran_b || 35}</span>
        </div>
        <div class="toc-item toc-appendix">
            <span class="toc-title">LAMPIRAN C: Laporan Kesehatan Sistem, Log Bug Terselesaikan & Backlog</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.lampiran_c || 39}</span>
        </div>
        <div class="toc-item toc-appendix">
            <span class="toc-title">LAMPIRAN D: Tanya-Jawab Teknis & Operasional (FAQ / Q&A)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">${pageMap.lampiran_d || 40}</span>
        </div>
    </div>
</div>
`;
}

function markdownToHtmlClean(content) {
    let html = content;

    // PASS 1: Convert Diagrams 1-12 to Clean Placeholders (PROTECT FROM REGEXES)
    let diagIdx = 0;
    html = html.replace(/!\[(.*?)\]\(diagrams\/(.*?)\.svg\)[\s\S]*?```mermaid[\s\S]*?```/g, () => {
        diagIdx++;
        return `<!-- DIAGRAM_${diagIdx}_PLACEHOLDER -->`;
    });

    // PASS 2: Markdown Text Formatting
    html = html.replace(/^#### (.*$)/gim, '<h4>$1</h4>');
    html = html.replace(/^### (.*$)/gim, '<h3>$1</h3>');
    html = html.replace(/^## (.*$)/gim, '<div class="chapter-break"></div><h2>$1</h2>');
    html = html.replace(/^# (PENUTUP.*$)/gim, '<div class="chapter-break"></div><h1 class="chapter-title">$1</h1>');
    html = html.replace(/^# (LAMPIRAN.*$)/gim, '<div class="chapter-break"></div><h1 class="chapter-title">$1</h1>');
    html = html.replace(/^# (.*$)/gim, '<h1>$1</h1>');

    // Code blocks with syntax formatting
    html = html.replace(/```(sql|text|bash|json)?\r?\n([\s\S]*?)```/g, (match, lang, code) => {
        const safeCode = code
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
        return `\n\n<div class="code-container"><div class="code-header">${(lang || 'CODE').toUpperCase()}</div><pre class="code-block ${lang || ''}"><code>${safeCode.trim()}</code></pre></div>\n\n`;
    });

    // Inline code
    html = html.replace(/`([^`]+)`/g, '<code class="inline-code">$1</code>');

    // Bold & italic (Safe now because SVGs are not injected yet!)
    html = html.replace(/\*\*(.*?)\*\*/gim, '<strong>$1</strong>');
    html = html.replace(/\*(.*?)\*/gim, '<em>$1</em>');

    // Horizontal rules
    html = html.replace(/^---$/gim, '<hr/>');

    // Clean redundant <hr/> before and after chapter-break
    html = html.replace(/<hr\/>\s*(<div class="chapter-break">)/g, '$1');
    html = html.replace(/(<div class="chapter-break"><\/div>)\s*<hr\/>/g, '$1');

    // Tables
    html = html.replace(/\n\|(.*)\|\r?\n\|([-: |]+)\|\r?\n((?:\|.*\|\r?\n?)*)/g, (match, header, separator, rows) => {
        const ths = header.split('|').map(s => s.trim()).filter(s => s.length > 0).map(s => `<th>${s}</th>`).join('');
        const rowLines = rows.trim().split('\n');
        const trs = rowLines.map(r => {
            const tds = r.split('|').map(s => s.trim()).filter(s => s.length > 0).map(s => `<td>${s}</td>`).join('');
            return `<tr>${tds}</tr>`;
        }).join('\n');
        return `\n\n<table class="doc-table">\n<thead><tr>${ths}</tr></thead>\n<tbody>\n${trs}</tbody>\n</table>\n\n`;
    });

    // Lists
    html = html.replace(/^\s*-\s+(.*$)/gim, '<ul><li>$1</li></ul>');
    html = html.replace(/<\/ul>\s*<ul>/gim, '');
    html = html.replace(/^\s*\d+\.\s+(.*$)/gim, '<ol><li>$1</li></ol>');
    html = html.replace(/<\/ol>\s*<ol>/gim, '');

    // Callout notes
    html = html.replace(/> \[!NOTE\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-note"><strong>CATATAN:</strong><p>$1</p></div>');
    html = html.replace(/> \[!TIP\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-tip"><strong>PETUNJUK:</strong><p>$1</p></div>');
    html = html.replace(/> \[!IMPORTANT\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-important"><strong>PENTING:</strong><p>$1</p></div>');

    // Paragraphs
    html = html.split('\n\n').map(p => {
        p = p.trim();
        if (p.startsWith('<h') || p.startsWith('<table') || p.startsWith('<ul') || p.startsWith('<ol') || p.startsWith('<div') || p.startsWith('<hr') || p.startsWith('<!-- DIAGRAM_')) {
            return p;
        }
        if (p.length === 0) return '';
        return `<p>${p}</p>`;
    }).join('\n\n');

    // PASS 3: INJECT ALL 22 DIAGRAMS CLEANLY WITHOUT CORRUPTING THEIR INTERNAL SVG/CSS
    for (let i = 1; i <= 22; i++) {
        const dItem = allDiagramFiles.find(d => d.idx === i);
        if (dItem) {
            const placeholder = `<!-- DIAGRAM_${i}_PLACEHOLDER -->`;
            const svgContent = svgs[dItem.name] || '';
            const cardHtml = `
                <div class="diagram-card">
                    <div class="diagram-card-header">
                        <div class="diagram-card-title">DIAGRAM ${i}: ${dItem.title}</div>
                        <div class="diagram-card-badge">ARSITEKTUR SIPADI</div>
                    </div>
                    <div class="diagram-card-body">
                        ${svgContent}
                    </div>
                </div>
            `;
            html = html.replace(placeholder, cardHtml);
        }
    }

    return html;
}

console.log('--- 4. CONVERTING MARKDOWN TO CLEAN HTML ---');
let bodyHtml = markdownToHtmlClean(md);

// Strip out any redundant markdown header/TOC so content begins cleanly with BAB 1 on Page 3
bodyHtml = bodyHtml.replace(/^[\s\S]*?(?:<div class="chapter-break"><\/div>)?<h2>BAB 1/i, '<h2>BAB 1');

function assembleFullHtml(pageMap) {
    const proposalTOCHtml = buildTableOfContents(pageMap);

    return `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Panduan & Dokumentasi Alur Sistem SIPADI - PT Sang Hyang Seri</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 14mm 16mm 14mm;
            @bottom-right {
                content: counter(page);
                font-family: 'Segoe UI', Arial, sans-serif;
                font-size: 8pt;
                color: #64748b;
            }
        }
        @page :first {
            margin: 0;
        }

        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
            background-color: #ffffff;
            line-height: 1.55;
            font-size: 9.5pt;
            margin: 0;
            padding: 0;
        }

        /* ---------------- CANVA COVER (PAGE 1) ---------------- */
        .canva-cover-page {
            page-break-after: always;
            width: 100%;
            height: 297mm;
            box-sizing: border-box;
            position: relative;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .cover-top-blue {
            height: 64%;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 40%, #075985 85%, #0c4a6e 100%);
            position: relative;
            padding: 40px 48px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #ffffff;
            overflow: hidden;
        }

        .bg-circle-1 {
            position: absolute;
            width: 480px;
            height: 480px;
            right: -120px;
            top: -120px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0) 70%);
            pointer-events: none;
        }

        .bg-circle-2 {
            position: absolute;
            width: 320px;
            height: 320px;
            right: 40px;
            bottom: -80px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(56,189,248,0.18) 0%, rgba(56,189,248,0) 70%);
            pointer-events: none;
        }

        .cover-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 2;
        }

        .logo-capsule {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            padding: 8px 18px;
            border-radius: 30px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
            gap: 12px;
        }

        .logo-img-danantara { height: 26px; width: auto; object-fit: contain; }
        .logo-divider { width: 1.5px; height: 20px; background-color: #cbd5e1; }
        .logo-img-shs { height: 24px; width: auto; object-fit: contain; }

        .cover-edition {
            font-size: 8.5pt;
            font-weight: 700;
            letter-spacing: 2px;
            color: #e0f2fe;
            text-transform: uppercase;
            z-index: 2;
        }

        .cover-hero-content {
            z-index: 2;
            margin-bottom: 24px;
        }

        .cover-badge-top {
            font-size: 9pt;
            font-weight: 700;
            letter-spacing: 2.5px;
            color: #bae6fd;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .cover-sipadi-title {
            font-size: 54pt;
            font-weight: 900;
            line-height: 0.95;
            letter-spacing: -1.5px;
            color: #ffffff;
            margin: 0 0 10px 0;
        }

        .sipadi-dot { color: #84cc16; }

        .cover-sipadi-sub {
            font-size: 15pt;
            font-weight: 600;
            color: #f0fdf4;
            margin-bottom: 16px;
            letter-spacing: 0.2px;
        }

        .cover-sipadi-desc {
            font-size: 9.5pt;
            color: #e0f2fe;
            line-height: 1.5;
            max-width: 520px;
        }

        .cover-stripe-green {
            height: 8px;
            background: linear-gradient(90deg, #84cc16 0%, #22c55e 50%, #10b981 100%);
            width: 100%;
        }

        .cover-bottom-white {
            height: 36%;
            background: #ffffff;
            padding: 28px 48px 32px 48px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .cakupan-title-wrap {
            border-bottom: 2px solid #0284c7;
            padding-bottom: 6px;
            margin-bottom: 14px;
            display: inline-block;
            align-self: flex-start;
        }

        .cakupan-title {
            font-size: 9pt;
            font-weight: 800;
            letter-spacing: 1.5px;
            color: #0369a1;
            text-transform: uppercase;
        }

        .cakupan-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
        }

        .cakupan-card {
            border-top: 2px solid #0284c7;
            padding-top: 8px;
        }

        .cakupan-card-num {
            font-size: 10pt;
            font-weight: 800;
            color: #0284c7;
            margin-bottom: 2px;
        }

        .cakupan-card-title {
            font-size: 9pt;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .cakupan-card-desc {
            font-size: 7.5pt;
            color: #64748b;
            line-height: 1.35;
        }

        .cover-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 12px;
            margin-top: 10px;
        }

        .footer-team { font-size: 8pt; color: #64748b; font-weight: 500; }
        .footer-shs { font-size: 8pt; color: #0f172a; font-weight: 700; letter-spacing: 0.3px; }

        /* ---------------- PROPOSAL TABLE OF CONTENTS (PAGE 2) ---------------- */
        .toc-page-container {
            page-break-after: always;
            box-sizing: border-box;
        }

        .toc-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 4px;
            margin-bottom: 8px;
        }

        .toc-main-heading { font-size: 14pt; font-weight: 800; color: #0f172a; letter-spacing: 1px; }
        .toc-col-label { font-size: 8pt; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }

        .toc-list { display: flex; flex-direction: column; }
        .toc-item { display: flex; align-items: baseline; margin-bottom: 1px; }
        .toc-item.toc-bab { margin-top: 4px; margin-bottom: 1px; font-weight: 700; font-size: 8pt; color: #0369a1; }
        .toc-item.toc-sub { font-size: 7.5pt; color: #334155; padding-left: 10px; }
        .toc-item.toc-appendix { margin-top: 5px; margin-bottom: 1px; font-weight: 700; font-size: 8pt; color: #0f766e; }
        .toc-dots { flex: 1; border-bottom: 1px dotted #94a3b8; margin: 0 5px; position: relative; top: -3px; }
        .toc-page { font-weight: 700; color: #0f172a; text-align: right; min-width: 18px; }

        /* ---------------- CONTENT STYLING ---------------- */
        .chapter-break {
            page-break-before: always;
        }

        h1.chapter-title {
            color: #0369a1;
            font-size: 15pt;
            font-weight: 800;
            border-bottom: 2px solid #0284c7;
            padding-bottom: 6px;
            margin-top: 0;
            margin-bottom: 14px;
        }

        h2 {
            color: #0f172a;
            font-size: 13.5pt;
            font-weight: 700;
            border-bottom: 1.5px solid #0284c7;
            padding-bottom: 5px;
            margin-top: 0;
            margin-bottom: 12px;
        }

        h3 {
            color: #0369a1;
            font-size: 10.5pt;
            font-weight: 600;
            margin-top: 14px;
            margin-bottom: 6px;
        }

        h4 {
            color: #0369a1;
            font-size: 8.5pt;
            font-weight: 700;
            margin-top: 8px;
            margin-bottom: 3px;
        }

        p {
            margin-top: 0;
            margin-bottom: 8px;
            text-align: justify;
        }

        ul, ol {
            margin-top: 2px;
            margin-bottom: 8px;
            padding-left: 20px;
        }

        li {
            margin-bottom: 3px;
        }

        hr {
            border: none;
            border-top: 1px solid #e2e8f0;
            margin: 14px 0;
        }

        .doc-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 0;
            font-size: 8.5pt;
        }

        .doc-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: 600;
            padding: 6px 10px;
            border: 1px solid #1e293b;
            text-align: left;
        }

        .doc-table td {
            padding: 5px 10px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }

        .doc-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .callout {
            border-left: 4px solid #0284c7;
            background-color: #f0f9ff;
            padding: 8px 12px;
            margin: 10px 0;
            border-radius: 0 4px 4px 0;
            font-size: 8.5pt;
        }

        .callout-tip {
            border-left-color: #10b981;
            background-color: #f0fdf4;
        }

        .callout-important {
            border-left-color: #f59e0b;
            background-color: #fffbeb;
        }

        .inline-code {
            font-family: Consolas, 'Courier New', monospace;
            background-color: #f1f5f9;
            color: #0369a1;
            padding: 1px 4px;
            border-radius: 3px;
            font-size: 8.5pt;
        }

        .code-container {
            margin: 6px 0 10px 0 !important;
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid #1e293b;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
            page-break-inside: avoid;
        }

        .code-header {
            background-color: #1e293b;
            color: #94a3b8;
            font-size: 7pt !important;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 3px 10px !important;
            border-bottom: 1px solid #334155;
        }

        .code-block {
            margin: 0;
            padding: 6px 10px !important;
            background-color: #0f172a;
            color: #f8fafc;
            font-family: Consolas, 'Courier New', monospace;
            font-size: 7.5pt !important;
            line-height: 1.35 !important;
            overflow-x: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        /* ---------------- DIAGRAM CARD UI (A4 PROPORTIONAL) ---------------- */
        .diagram-card {
            border: 1.5px solid #0284c7;
            border-radius: 6px;
            margin: 12px 0 16px 0;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            page-break-inside: avoid;
            overflow: hidden;
        }

        .diagram-card-header {
            background: linear-gradient(90deg, #f0f9ff 0%, #e0f2fe 100%);
            border-bottom: 1.5px solid #0284c7;
            padding: 6px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .diagram-card-title {
            font-size: 8.5pt;
            font-weight: 700;
            color: #0369a1;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .diagram-card-badge {
            background: #0284c7;
            color: #ffffff;
            font-size: 7pt;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 10px;
            letter-spacing: 0.5px;
        }

        .diagram-card-body {
            padding: 12px 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #ffffff;
        }

        .diagram-card-body svg {
            display: block;
            margin: 0 auto;
            max-width: 95% !important;
            max-height: 420px !important;
            height: auto !important;
            width: auto !important;
        }
    </style>
</head>
<body>

${canvaCoverHtml}

${proposalTOCHtml}

${bodyHtml}

</body>
</html>`;
}

console.log('--- 5. RENDERING PERFECT ENTERPRISE PDF VIA MICROSOFT EDGE ---');
const exactPageMap = {
    bab1: 3, bab1_4: 5, bab1_5: 5, bab1_6: 7,
    bab2: 8, bab2_4: 9, bab2_5: 9,
    bab3: 10, bab3_3: 11, bab3_4: 12, bab3_5: 12, bab3_6: 12,
    bab4: 13, bab4_3: 14, bab4_4: 14, bab4_5: 14,
    bab5: 15, bab5_3: 16, bab5_4: 16,
    bab6: 17, bab6_4: 18,
    bab7: 18, bab7_3: 19, bab7_4: 19, bab7_5: 20,
    bab8: 21, bab8_4: 22,
    penutup: 23,
    lampiran_a: 24,
    lampiran_b: 30,
    lampiran_c: 33,
    lampiran_d: 35
};
const fullHtml = assembleFullHtml(exactPageMap);
fs.writeFileSync(htmlPath, fullHtml, 'utf8');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfPath}" --print-to-pdf-no-header file:///${htmlPath.replace(/\\/g, '/')}`;

try {
    execSync(edgeCmd, { stdio: 'inherit' });
    const stats = fs.statSync(pdfPath);
    console.log(`SUCCESS! Complete Enterprise PDF generated: ${pdfPath} (${(stats.size / 1024).toFixed(1)} KB)`);
} catch(err) {
    console.error('Error generating PDF:', err);
}

// Generate Word document (.doc)
console.log('--- 6. GENERATING WORD DOCUMENT (.DOC) ---');
fs.writeFileSync(docPath, fullHtml, 'utf8');
const docStats = fs.statSync(docPath);
console.log(`SUCCESS! Word Document generated: ${docPath} (${(docStats.size / 1024).toFixed(1)} KB)`);

console.log('--- ENTERPRISE BOOK BUILD COMPLETE! ---');
