const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const scriptsDir = path.join(baseDir, 'scripts');
const diagramsDir = path.join(baseDir, 'diagrams');
const assetsDir = path.join(baseDir, 'assets');
const pdfPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf');
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const mdPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');

console.log('--- 1. LOADING LOGOS & DIAGRAMS ---');
const logoDanantaraBase64 = fs.readFileSync(path.join(assetsDir, 'logo_danantara_indonesia.png')).toString('base64');
const logoSHSBase64 = fs.readFileSync(path.join(assetsDir, 'logo_sang_hyang_seri_persero.png')).toString('base64');

const diagramFiles = [
    { idx: 1, name: '01_peta_global_alur_sipadi', title: 'PETA GLOBAL ALUR SISTEM SIPADI' },
    { idx: 2, name: '02_resolusi_data_era_dokumen', title: 'RESOLUSI DATA DOKUMEN (DUAL-ENGINE READ ADAPTER)' },
    { idx: 3, name: '03_modul_rekam_activity', title: 'ACTIVITY DIAGRAM MODUL REKAM' },
    { idx: 4, name: '04_kotak_proses_sequence', title: 'SEQUENCE DIAGRAM KOTAK PROSES' },
    { idx: 5, name: '05_rantai_disposisi_flowchart', title: 'FLOWCHART ALUR SURAT & MEMORANDUM (DISPOSISI)' },
    { idx: 6, name: '06_modul_arsip_flowchart', title: 'FLOWCHART MODUL ARSIP SIPADI' },
    { idx: 7, name: '07_siklus_status_dokumen', title: 'SIKLUS STATUS DOKUMEN SIPADI' },
    { idx: 8, name: '08_pembatalan_dokumen_flowchart', title: 'FLOWCHART PEMBATALAN SURAT & MEMORANDUM' },
    { idx: 9, name: '09_class_diagram_model', title: 'MODEL ENTITY RELATIONSHIP ARSITEKTUR SIPADI' }
];

const svgs = {};
diagramFiles.forEach(d => {
    const fPath = path.join(diagramsDir, `${d.name}.svg`);
    if (fs.existsSync(fPath)) {
        svgs[d.name] = fs.readFileSync(fPath, 'utf8');
    }
});

console.log('--- 2. PURGING UNWANTED TERMS & TIM KHUSUS ---');
let md = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md', 'utf8');

// A. Clean Point 1: Remove all ID FOOD & Holding terms
md = md.replace(/### PT SANG HYANG SERI \(Member of ID FOOD\)/gim, '### PT SANG HYANG SERI');
md = md.replace(/\*\*PT Sang Hyang Seri \(Member of ID FOOD\)\*\*/gim, '**PT Sang Hyang Seri**');
md = md.replace(/\(Holding ID FOOD, Kementerian BUMN, vendor, dsb\.\)/gim, '(Kementerian BUMN, vendor mitra, dsb.)');
md = md.replace(/Member of ID FOOD/gim, '');
md = md.replace(/HOLDING PANGAN INDONESIA/gim, '');

// B. Clean Point 6: Remove math symbols and LaTeX
md = md.replace(/\$>\s*1\$/gim, 'lebih dari 1');
md = md.replace(/\$\\rightarrow\$/gim, '→');
md = md.replace(/\\rightarrow/gim, '→');

// C. REMOVE TIM KHUSUS / GUGUS TUGAS (Belum termasuk dalam SIPADI)
md = md.replace(/\s*-\s*\*\*Tim Khusus[^\n]*/gim, '');
md = md.replace(/Tim Khusus\s*\/?\s*Gugus Tugas/gim, '');
md = md.replace(/Definitif, Plh, Plt, Tim Khusus/gim, 'Definitif, Plh, Plt');
md = md.replace(/Definitif, Plh, Plt, Tim Khusus, dsb\./gim, 'Definitif, Plh, Plt');

// D. PURGE 'DINAS' & 'NASKAH DINAS' COMPLETELY (Gunakan istilah asli SIPADI)
md = md.replace(/tata kelola naskah dinas elektronik dan arsip digital/gim, 'tata kelola persuratan elektronik dan arsip digital');
md = md.replace(/tata kelola persuratan dinas elektronik/gim, 'tata kelola persuratan elektronik');
md = md.replace(/tata kelola persuratan dinas resmi/gim, 'tata kelola persuratan resmi');
md = md.replace(/persuratan dinas/gim, 'persuratan');
md = md.replace(/naskah dinas/gim, 'surat dan memorandum');
md = md.replace(/Naskah dinas/gim, 'Surat dan memorandum');
md = md.replace(/NASKAH DINAS/gim, 'SURAT & MEMORANDUM');
md = md.replace(/nota dinas internal/gim, 'komunikasi resmi internal perusahaan');
md = md.replace(/nota dinas/gim, 'memorandum internal');
md = md.replace(/Nota dinas/gim, 'Memorandum internal');
md = md.replace(/surat dinas resmi/gim, 'surat keluar resmi');
md = md.replace(/surat dinas masuk/gim, 'surat masuk dari pihak eksternal');
md = md.replace(/surat dinas/gim, 'surat keluar');
md = md.replace(/Surat dinas/gim, 'Surat keluar');
md = md.replace(/SURAT DINAS/gim, 'SURAT KELUAR');
md = md.replace(/rumah dinas/gim, 'perusahaan');
md = md.replace(/Rumah Dinas/gim, 'Perusahaan');
md = md.replace(/naskah/gim, 'dokumen');
md = md.replace(/Naskah/gim, 'Dokumen');
// Catch any remaining standalone 'dinas'
md = md.replace(/\bdinas\b/gim, '');
md = md.replace(/  +/g, ' ');

// Refine section titles
md = md.replace(/### 1\.1 Gambaran Umum & Siklus Hidup surat dan memorandum SIPADI/g, '### 1.1 Gambaran Umum & Siklus Dokumen SIPADI');
md = md.replace(/### 1\.2 Konsep Multi-Assignment \(Definitif, Plh, Plt, Tim Khusus\)/g, '### 1.2 Konsep Multi-Assignment (Definitif, Plh, Plt)');
md = md.replace(/## BAB 3: Alur Modul Rekam \(Drafting s\.d\. Kirim dokumen\)/g, '## BAB 3: Alur Modul Rekam (Surat Keluar, Memorandum, Surat Tugas)');
md = md.replace(/### 3\.3 Perekaman Surat Tugas & Surat Masuk/g, '### 3.3 Perekaman Surat Tugas & Surat Masuk');
md = md.replace(/## BAB 4: Alur Modul Kotak Proses \(Review s\.d\. Terbit Sah\)/g, '## BAB 4: Alur Modul Kotak Proses (Draft, Persetujuan, Finalisasi, Status)');
md = md.replace(/## BAB 5: Alur Surat Penerima s\.d\. Disposisi/g, '## BAB 5: Alur Surat & Memorandum (Masuk, Tembusan, Disposisi)');
md = md.replace(/### 5\.1 Distribusi ke Kotak Masuk \(Kepada vs Tembusan\)/g, '### 5.1 Distribusi Otomatis ke Kotak Masuk & Tembusan');
md = md.replace(/## BAB 6: Alur Modul Arsip Digital/g, '## BAB 6: Alur Modul Arsip SIPADI');
md = md.replace(/### 6\.4 Flowchart Modul Arsip/g, '### 6.4 Flowchart Modul Arsip SIPADI');
md = md.replace(/## BAB 7: Alur Modul Pembatalan \(Document Cancellation Lifecycle\)/g, '## BAB 7: Alur Modul Batal (Surat Keluar & Memorandum)');
md = md.replace(/### 7\.1 Pembatalan dokumen Draft vs Pembatalan dokumen Terbit Sah/g, '### 7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah');
md = md.replace(/### 7\.4 State Transition Diagram & Flowchart Pembatalan/g, '### 7.4 Flowchart Tata Kelola Pembatalan Dokumen');
md = md.replace(/## BAB 8: Class Diagram & Model Entity Relationship/g, '## BAB 8: Class Diagram & Model Entity Relationship SIPADI');
md = md.replace(/### 8\.1 Model Inti Transaksi surat dan memorandum/g, '### 8.1 Model Inti Transaksi Surat & Memorandum');
md = md.replace(/### 8\.2 Model Arsitektur Modern Canonical/g, '### 8.2 Model Arsitektur SSOT Jabatan');
md = md.replace(/### 8\.4 Comprehensive Class Diagram \(Mermaid\)/g, '### 8.4 Entity Relationship Diagram Arsitektur SIPADI');

const markdownTOC = `## DAFTAR ISI

| Struktur Dokumen | Bab / Sub-Bab Judul | Halaman |
| :--- | :--- | :---: |
| **BAB 1** | **PETA GLOBAL SISTEM & PRINSIP MULTI-ASSIGNMENT** | **3** |
| | 1.1 Gambaran Umum & Siklus Dokumen SIPADI | 3 |
| | 1.2 Konsep Multi-Assignment (Definitif, Plh, Plt) | 3 |
| | 1.3 Matriks Aktor Sistem & Wewenang | 3 |
| | 1.4 Flowchart Alur Global SIPADI | 4 |
| **BAB 2** | **ARSITEKTUR TRANSISI ERA: 100% ASSIGNMENT TANPA MERUSAK DATA HISTORIS** | **5** |
| | 2.1 Karakteristik Dokumen SIPADI (Era Legacy, Hybrid, Modern SSOT) | 5 |
| | 2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru) | 5 |
| | 2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis) | 5 |
| | 2.4 Kebijakan Data: Zero Database Alteration & Proteksi Arsip | 6 |
| | 2.5 Diagram Resolusi Data (Dual-Engine Read Adapter) | 6 |
| **BAB 3** | **ALUR MODUL REKAM (SURAT KELUAR, MEMORANDUM, SURAT TUGAS)** | **7** |
| | 3.1 Perekaman Surat Keluar (Internal & Eksternal) | 7 |
| | 3.2 Perekaman Memorandum Elektronik | 7 |
| | 3.3 Perekaman Surat Tugas & Surat Masuk | 7 |
| | 3.4 Validasi Tujuan (Kepada), Tembusan (Jabatan Saja) & Rantai Pemeriksa | 7 |
| | 3.5 Activity Diagram Modul Rekam | 8 |
| **BAB 4** | **ALUR MODUL KOTAK PROSES (DRAFT, PERSETUJUAN, FINALISASI, STATUS)** | **9** |
| | 4.1 Tahap 1: Draft & Penataan Urutan Pemeriksa | 9 |
| | 4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa) | 9 |
| | 4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code Sah) | 9 |
| | 4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi | 10 |
| | 4.5 Sequence Diagram Kotak Proses | 10 |
| **BAB 5** | **ALUR SURAT & MEMORANDUM (MASUK, TEMBUSAN, DISPOSISI)** | **11** |
| | 5.1 Distribusi Otomatis ke Kotak Masuk & Tembusan | 11 |
| | 5.2 Manajemen Status Baca (Tracking Unread → Read) | 11 |
| | 5.3 Rantai Disposisi Berjenjang (Instruksi & Target Jabatan) | 11 |
| | 5.4 Flowchart Alur Distribusi & Disposisi | 12 |
| **BAB 6** | **ALUR MODUL ARSIP SIPADI** | **13** |
| | 6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip | 13 |
| | 6.2 Hak Keterbacaan Dokumen (Unit Kerja vs Korporasi) | 13 |
| | 6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi | 13 |
| | 6.4 Flowchart Modul Arsip SIPADI | 14 |
| **BAB 7** | **ALUR MODUL BATAL (SURAT KELUAR & MEMORANDUM)** | **15** |
| | 7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah | 15 |
| | 7.2 Dampak Transaksional & Sistematis Pembatalan | 15 |
| | 7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan | 16 |
| | 7.4 Flowchart Tata Kelola Pembatalan Dokumen | 17 |
| **BAB 8** | **CLASS DIAGRAM & MODEL ENTITY RELATIONSHIP SIPADI** | **18** |
| | 8.1 Model Inti Transaksi Surat & Memorandum | 18 |
| | 8.2 Model Arsitektur SSOT Jabatan | 18 |
| | 8.3 Model Master Organisasi & Penugasan | 18 |
| | 8.4 Entity Relationship Diagram Arsitektur SIPADI | 19 |
`;

md = md.replace(/## DAFTAR ISI[\s\S]*?(?=## BAB 1)/i, markdownTOC + '\n\n---\n\n');
fs.writeFileSync(mdPath, md, 'utf8');

// Verify that dinas count is exactly 0
const dinasCountInMd = (md.match(/\bdinas\b/gi) || []).length;
console.log(`Purity check -> 'dinas' occurrences in MD: ${dinasCountInMd}`);

console.log('--- 3. CREATING INTEGRATED CANVA COVER + PROPOSAL TOC ---');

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
                Panduan penggunaan dan dokumentasi alur E-Office digital: dari perekaman, pemeriksaan, tanda tangan elektronik, hingga distribusi dan pengarsipan.
            </div>
        </div>
    </div>

    <div class="cover-stripe-green"></div>

    <div class="cover-bottom-white">
        <div class="cakupan-title-wrap">
            <div class="cakupan-title">CAKUPAN DOKUMENTASI</div>
        </div>

        <div class="cakupan-grid">
            <div class="cakupan-card">
                <div class="cakupan-card-num">01</div>
                <div class="cakupan-card-title">Memorandum</div>
                <div class="cakupan-card-desc">Draft, persetujuan, tanda tangan elektronik, distribusi</div>
            </div>

            <div class="cakupan-card">
                <div class="cakupan-card-num">02</div>
                <div class="cakupan-card-title">Surat Keluar</div>
                <div class="cakupan-card-desc">Rekam, tanda tangan elektronik, cetak</div>
            </div>

            <div class="cakupan-card">
                <div class="cakupan-card-num">03</div>
                <div class="cakupan-card-title">Disposisi</div>
                <div class="cakupan-card-desc">Tindak lanjut penerima dan disposisi berantai</div>
            </div>

            <div class="cakupan-card">
                <div class="cakupan-card-num">04</div>
                <div class="cakupan-card-title">Arsip Digital</div>
                <div class="cakupan-card-desc">Penyimpanan permanen dokumen terbit</div>
            </div>
        </div>

        <div class="cover-footer">
            <div class="footer-team">Disusun oleh Tim Information Technology</div>
            <div class="footer-shs">PT Sang Hyang Seri (Persero)</div>
        </div>
    </div>
</div>
`;

const proposalTOCHtml = `
<div class="toc-page-container">
    <div class="toc-header-bar">
        <div class="toc-main-heading">DAFTAR ISI</div>
        <div class="toc-col-label">Halaman</div>
    </div>

    <div class="toc-list">
        <!-- BAB 1 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 1 &nbsp; PETA GLOBAL SISTEM & PRINSIP MULTI-ASSIGNMENT</span>
            <span class="toc-dots"></span>
            <span class="toc-page">3</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.1 Gambaran Umum & Siklus Dokumen SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">3</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.2 Konsep Multi-Assignment (Definitif, Plh, Plt)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">3</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.3 Matriks Aktor Sistem & Wewenang</span>
            <span class="toc-dots"></span>
            <span class="toc-page">3</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.4 Flowchart Alur Global SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">4</span>
        </div>

        <!-- BAB 2 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 2 &nbsp; ARSITEKTUR TRANSISI ERA: 100% ASSIGNMENT</span>
            <span class="toc-dots"></span>
            <span class="toc-page">5</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.1 Karakteristik Dokumen SIPADI (Era Legacy, Hybrid, Modern SSOT)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">5</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">5</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">5</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.4 Kebijakan Data: Zero Database Alteration & Proteksi Arsip</span>
            <span class="toc-dots"></span>
            <span class="toc-page">6</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.5 Diagram Resolusi Data (Dual-Engine Read Adapter)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">6</span>
        </div>

        <!-- BAB 3 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 3 &nbsp; ALUR MODUL REKAM (SURAT KELUAR, MEMO, SURAT TUGAS)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.1 Perekaman Surat Keluar (Internal & Eksternal)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.2 Perekaman Memorandum Elektronik</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.3 Perekaman Surat Tugas & Surat Masuk</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.4 Validasi Tujuan (Kepada), Tembusan (Jabatan Saja) & Rantai Pemeriksa</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.5 Activity Diagram Modul Rekam</span>
            <span class="toc-dots"></span>
            <span class="toc-page">8</span>
        </div>

        <!-- BAB 4 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 4 &nbsp; ALUR MODUL KOTAK PROSES (DRAFT, PERSETUJUAN, FINALISASI)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">9</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.1 Tahap 1: Draft & Penataan Urutan Pemeriksa</span>
            <span class="toc-dots"></span>
            <span class="toc-page">9</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">9</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code Sah)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">9</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi</span>
            <span class="toc-dots"></span>
            <span class="toc-page">10</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.5 Sequence Diagram Kotak Proses</span>
            <span class="toc-dots"></span>
            <span class="toc-page">10</span>
        </div>

        <!-- BAB 5 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 5 &nbsp; ALUR SURAT & MEMORANDUM (MASUK, TEMBUSAN, DISPOSISI)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">11</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.1 Distribusi Otomatis ke Kotak Masuk & Tembusan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">11</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.2 Manajemen Status Baca (Tracking Unread → Read)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">11</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.3 Rantai Disposisi Berjenjang (Instruksi & Target Jabatan)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">11</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.4 Flowchart Alur Distribusi & Disposisi</span>
            <span class="toc-dots"></span>
            <span class="toc-page">12</span>
        </div>

        <!-- BAB 6 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 6 &nbsp; ALUR MODUL ARSIP SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">13</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip</span>
            <span class="toc-dots"></span>
            <span class="toc-page">13</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.2 Hak Keterbacaan Dokumen (Unit Kerja vs Korporasi)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">13</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi</span>
            <span class="toc-dots"></span>
            <span class="toc-page">13</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.4 Flowchart Modul Arsip SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">14</span>
        </div>

        <!-- BAB 7 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 7 &nbsp; ALUR MODUL BATAL (SURAT KELUAR & MEMORANDUM)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">15</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah</span>
            <span class="toc-dots"></span>
            <span class="toc-page">15</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.2 Dampak Transaksional & Sistematis Pembatalan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">15</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">16</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.4 Flowchart Tata Kelola Pembatalan Dokumen</span>
            <span class="toc-dots"></span>
            <span class="toc-page">17</span>
        </div>

        <!-- BAB 8 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 8 &nbsp; CLASS DIAGRAM & MODEL ENTITY RELATIONSHIP</span>
            <span class="toc-dots"></span>
            <span class="toc-page">18</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.1 Model Inti Transaksi Surat & Memorandum</span>
            <span class="toc-dots"></span>
            <span class="toc-page">18</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.2 Model Arsitektur SSOT Jabatan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">18</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.3 Model Master Organisasi & Penugasan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">18</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.4 Entity Relationship Diagram Arsitektur SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">19</span>
        </div>
    </div>
</div>
`;

let bodyHtml = markdownToHtmlClean(md);
bodyHtml = bodyHtml.replace(/^[\s\S]*?(?=<div class="chapter-break"><\/div><h2>BAB 1)/i, '');

const fullHtml = `<!DOCTYPE html>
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
        @page :first {
            margin: 0;
        }

        * {
            box-sizing: border-box;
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

        /* 1. CANVA-STYLE EXECUTIVE FULL BLEED COVER PAGE (PAGE 1) */
        .canva-cover-page {
            width: 100%;
            height: 100vh;
            display: flex;
            flex-direction: column;
            page-break-after: always;
            position: relative;
            background: #ffffff;
            overflow: hidden;
        }
        .cover-top-blue {
            height: 58%;
            background: linear-gradient(145deg, #02539a 0%, #006ebc 60%, #0080d6 100%);
            position: relative;
            padding: 42px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            color: #ffffff;
        }
        .bg-circle-1 {
            position: absolute;
            top: -120px;
            right: -80px;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: rgba(0, 75, 140, 0.45);
            pointer-events: none;
        }
        .bg-circle-2 {
            position: absolute;
            bottom: -150px;
            right: 120px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: rgba(0, 115, 200, 0.35);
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
            padding: 9px 22px;
            border-radius: 36px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
            gap: 18px;
        }
        .logo-img-danantara {
            height: 34px;
            width: auto;
            display: block;
        }
        .logo-divider {
            width: 1.5px;
            height: 28px;
            background: #cbd5e1;
        }
        .logo-img-shs {
            height: 38px;
            width: auto;
            display: block;
        }
        .cover-edition {
            font-size: 9pt;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #ffffff;
            opacity: 0.95;
            z-index: 2;
        }
        .cover-hero-content {
            z-index: 2;
            margin-top: 15px;
            margin-bottom: 25px;
        }
        .cover-badge-top {
            font-size: 9.5pt;
            font-weight: 700;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: #e0f2fe;
            margin-bottom: 8px;
        }
        .cover-sipadi-title {
            font-size: 64pt;
            font-weight: 900;
            line-height: 1;
            letter-spacing: -1.5px;
            color: #ffffff;
            margin-bottom: 6px;
        }
        .sipadi-dot {
            color: #84cc16;
        }
        .cover-sipadi-sub {
            font-size: 16pt;
            font-weight: 600;
            color: #ffffff;
            letter-spacing: 0.5px;
            margin-bottom: 22px;
        }
        .cover-sipadi-desc {
            font-size: 9.5pt;
            line-height: 1.6;
            color: #e0f2fe;
            max-width: 580px;
            font-weight: 400;
        }
        .cover-stripe-green {
            height: 5px;
            width: 100%;
            background: #84cc16;
            flex-shrink: 0;
            z-index: 3;
        }
        .cover-bottom-white {
            height: 42%;
            background: #ffffff;
            padding: 38px 48px 30px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .cakupan-title-wrap {
            margin-bottom: 24px;
        }
        .cakupan-title {
            font-size: 9pt;
            font-weight: 800;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            color: #0284c7;
            display: inline-block;
            border-bottom: 2px solid #0284c7;
            padding-bottom: 4px;
        }
        .cakupan-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: auto;
        }
        .cakupan-card {
            border-top: 2px solid #0284c7;
            padding-top: 10px;
        }
        .cakupan-card-num {
            font-size: 8.5pt;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 4px;
        }
        .cakupan-card-title {
            font-size: 11pt;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 8px;
        }
        .cakupan-card-desc {
            font-size: 8pt;
            color: #475569;
            line-height: 1.45;
        }
        .cover-footer {
            border-top: 1px solid #e2e8f0;
            padding-top: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8.5pt;
            color: #64748b;
        }
        .footer-shs {
            font-weight: 700;
            color: #0f172a;
        }

        /* 2. PROPOSAL / SKRIPSI MODERN TABLE OF CONTENTS (PAGE 2) */
        .toc-page-container {
            page-break-after: always;
            padding-top: 4px;
        }
        .toc-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2.5px solid #0f172a;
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
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .toc-list {
            display: flex;
            flex-direction: column;
            gap: 2.5px;
        }
        .toc-item {
            display: flex;
            align-items: baseline;
            width: 100%;
            line-height: 1.35;
        }
        .toc-item.toc-bab {
            font-size: 8.6pt;
            font-weight: 700;
            color: #0f172a;
            margin-top: 5px;
            padding-bottom: 1px;
        }
        .toc-item.toc-bab .toc-title {
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }
        .toc-item.toc-bab .toc-page {
            font-weight: 700;
            color: #0f172a;
        }
        .toc-item.toc-sub {
            font-size: 8pt;
            font-weight: 500;
            color: #334155;
            padding-left: 18px;
        }
        .toc-item.toc-sub .toc-title {
            color: #334155;
        }
        .toc-title {
            flex-shrink: 0;
            max-width: 82%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .toc-dots {
            flex-grow: 1;
            border-bottom: 1.2px dotted #94a3b8;
            margin: 0 8px;
            height: 1px;
            position: relative;
            top: -3px;
        }
        .toc-page {
            flex-shrink: 0;
            text-align: right;
            min-width: 22px;
            font-variant-numeric: tabular-nums;
            font-size: 8pt;
            color: #475569;
        }

        /* 3. HEADINGS & CONTENT */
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

        /* CALLOUTS */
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

        /* 4. BALANCED ENTERPRISE CARD WRAPPER */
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
    ${canvaCoverHtml}
    ${proposalTOCHtml}
    ${bodyHtml}
</body>
</html>`;

fs.writeFileSync(htmlPath, fullHtml, 'utf8');
console.log(`Saved Printable HTML: ${htmlPath}`);

console.log('--- 4. COMPILING FULL ENTERPRISE PDF VIA MICROSOFT EDGE ---');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfPath}" --print-to-pdf-no-header file:///${htmlPath.replace(/\\/g, '/')}`;

try {
    execSync(edgeCmd, { stdio: 'inherit' });
    const stats = fs.statSync(pdfPath);
    console.log(`SUCCESS! Complete Enterprise PDF generated: ${pdfPath} (${stats.size} bytes)`);
} catch(err) {
    console.error('Error generating PDF:', err);
}

function markdownToHtmlClean(content) {
    let html = content;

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

    // Diagrams replacement with Enterprise Card UI using pre-rendered SVGs
    let diagIdx = 0;
    html = html.replace(/!\[(.*?)\]\(diagrams\/(.*?)\.svg\)[\s\S]*?```mermaid[\s\S]*?```/g, (match, alt, name) => {
        const item = diagramFiles[diagIdx] || { title: alt, name: name };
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
