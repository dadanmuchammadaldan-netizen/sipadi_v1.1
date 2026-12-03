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
    { idx: 12, name: '09_class_diagram_model', title: 'MODEL ENTITY RELATIONSHIP ARSITEKTUR SIPADI' }
];

const svgs = {};
diagramFiles.forEach(d => {
    const fPath = path.join(diagramsDir, `${d.name}.svg`);
    if (fs.existsSync(fPath)) {
        svgs[d.name] = fs.readFileSync(fPath, 'utf8');
    }
});

console.log('--- 2. READING MASTER ENTERPRISE MARKDOWN ---');
let md = fs.readFileSync(mdPath, 'utf8');

// Purity verification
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
                Panduan komprehensif tata kelola persuratan elektronik, alur aktor, perekaman surat masuk dan memorandum, kotak proses berjenjang, penandatanganan elektronik, serta repositori arsip digital terpadu.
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
                <div class="cakupan-card-title">Disposisi & Arsip</div>
                <div class="cakupan-card-desc">Rantai disposisi hierarki dan repositori permanen dokumen terbit</div>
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
            <span class="toc-title">BAB 1 &nbsp; PETA GLOBAL SISTEM, MULTI-ASSIGNMENT & TATA KELOLA AKTOR</span>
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
            <span class="toc-title">1.4 Flowchart Alur Global SIPADI (Diagram 1)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">4</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.5 Alur Aktivitas & Peran Aktor SIPADI (Diagram 2)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">5</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">1.6 Tata Kelola Penambahan Assignment Jabatan (Diagram 3)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">6</span>
        </div>

        <!-- BAB 2 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 2 &nbsp; ARSITEKTUR TRANSISI ERA: 100% ASSIGNMENT</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.1 Karakteristik Dokumen SIPADI (Era Legacy, Hybrid, Modern SSOT)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">7</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.4 Kebijakan Data: Zero Database Alteration & Proteksi Arsip</span>
            <span class="toc-dots"></span>
            <span class="toc-page">8</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">2.5 Diagram Resolusi Data: Dual-Engine Read Adapter (Diagram 4)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">8</span>
        </div>

        <!-- BAB 3 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 3 &nbsp; ALUR MODUL REKAM (SURAT KELUAR, MEMO, SURAT MASUK & TUGAS)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">9</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.1 Perekaman Surat Keluar (Internal & Eksternal)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">9</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.2 Perekaman Memorandum Elektronik (Tata Kelola Memo Mandiri)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">9</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.3 Perekaman Surat Masuk Eksternal & Disposisi (Diagram 5)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">10</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.4 Perekaman Surat Tugas</span>
            <span class="toc-dots"></span>
            <span class="toc-page">11</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.5 Validasi Tujuan (Kepada), Tembusan & Rantai Pemeriksa</span>
            <span class="toc-dots"></span>
            <span class="toc-page">11</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">3.6 Activity Diagram Modul Rekam (Diagram 6)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">12</span>
        </div>

        <!-- BAB 4 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 4 &nbsp; ALUR MODUL KOTAK PROSES (DRAFT, PERSETUJUAN, FINALISASI)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">13</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.1 Tahap 1: Draft & Penataan Urutan Pemeriksa</span>
            <span class="toc-dots"></span>
            <span class="toc-page">13</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">13</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.3 Tahap 3: Penandatanganan Elektronik (TTE QR Code Sah)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">13</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi</span>
            <span class="toc-dots"></span>
            <span class="toc-page">14</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">4.5 Sequence Diagram Kotak Proses (Diagram 7)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">14</span>
        </div>

        <!-- BAB 5 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 5 &nbsp; ALUR SURAT & MEMORANDUM (MASUK, TEMBUSAN, DISPOSISI)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">15</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.1 Distribusi Otomatis ke Kotak Masuk & Tembusan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">15</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.2 Manajemen Status Baca (Tracking Unread → Read)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">15</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.3 Rantai Disposisi Berjenjang (Surat Masuk & Memorandum)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">15</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">5.4 Flowchart Alur Distribusi & Disposisi (Diagram 8)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">16</span>
        </div>

        <!-- BAB 6 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 6 &nbsp; ALUR MODUL ARSIP SIPADI</span>
            <span class="toc-dots"></span>
            <span class="toc-page">17</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip</span>
            <span class="toc-dots"></span>
            <span class="toc-page">17</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.2 Hak Keterbacaan Dokumen (Unit Kerja vs Korporasi)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">17</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi</span>
            <span class="toc-dots"></span>
            <span class="toc-page">17</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">6.4 Flowchart Modul Arsip SIPADI (Diagram 9)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">18</span>
        </div>

        <!-- BAB 7 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 7 &nbsp; ALUR MODUL BATAL (SURAT KELUAR & MEMORANDUM)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">19</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah</span>
            <span class="toc-dots"></span>
            <span class="toc-page">19</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.2 Dampak Transaksional & Sistematis Pembatalan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">19</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">20</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.4 Siklus Status Dokumen SIPADI (Diagram 10)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">20</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">7.5 Flowchart Tata Kelola Pembatalan Dokumen (Diagram 11)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">21</span>
        </div>

        <!-- BAB 8 -->
        <div class="toc-item toc-bab">
            <span class="toc-title">BAB 8 &nbsp; CLASS DIAGRAM & MODEL ENTITY RELATIONSHIP</span>
            <span class="toc-dots"></span>
            <span class="toc-page">22</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.1 Model Inti Transaksi Surat, Memorandum & Surat Masuk</span>
            <span class="toc-dots"></span>
            <span class="toc-page">22</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.2 Model Arsitektur SSOT Jabatan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">22</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.3 Model Master Organisasi & Penugasan</span>
            <span class="toc-dots"></span>
            <span class="toc-page">22</span>
        </div>
        <div class="toc-item toc-sub">
            <span class="toc-title">8.4 Entity Relationship Diagram Arsitektur SIPADI (Diagram 12)</span>
            <span class="toc-dots"></span>
            <span class="toc-page">23</span>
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
            right: -100px;
            width: 440px;
            height: 440px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,255,255,0.14) 0%, rgba(255,255,255,0.02) 70%, transparent 100%);
            pointer-events: none;
        }
        .bg-circle-2 {
            position: absolute;
            bottom: -80px;
            left: 20%;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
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
            background: rgba(255, 255, 255, 0.95);
            padding: 8px 18px;
            border-radius: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }
        .logo-img-danantara {
            height: 28px;
            width: auto;
            object-fit: contain;
        }
        .logo-divider {
            width: 1.5px;
            height: 22px;
            background-color: #cbd5e1;
            margin: 0 14px;
        }
        .logo-img-shs {
            height: 28px;
            width: auto;
            object-fit: contain;
        }
        .cover-edition {
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: 1.5px;
            color: rgba(255, 255, 255, 0.9);
            text-transform: uppercase;
            background: rgba(0, 0, 0, 0.2);
            padding: 5px 12px;
            border-radius: 20px;
        }

        .cover-hero-content {
            z-index: 2;
            margin-bottom: 25px;
        }
        .cover-badge-top {
            font-size: 9pt;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #bbf7d0;
            margin-bottom: 8px;
        }
        .cover-sipadi-title {
            font-size: 52pt;
            font-weight: 900;
            line-height: 1;
            letter-spacing: 3px;
            color: #ffffff;
            margin: 0;
            text-shadow: 0 3px 10px rgba(0,0,0,0.15);
        }
        .sipadi-dot {
            color: #4ade80;
        }
        .cover-sipadi-sub {
            font-size: 16pt;
            font-weight: 600;
            color: #e2e8f0;
            margin-top: 4px;
            letter-spacing: 0.5px;
        }
        .cover-sipadi-desc {
            font-size: 9pt;
            line-height: 1.6;
            color: #cbd5e1;
            max-width: 82%;
            margin-top: 14px;
        }

        .cover-stripe-green {
            height: 10px;
            background: linear-gradient(90deg, #10b981 0%, #34d399 50%, #059669 100%);
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        }

        .cover-bottom-white {
            height: 42%;
            padding: 32px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #ffffff;
        }
        .cakupan-title-wrap {
            margin-bottom: 12px;
        }
        .cakupan-title {
            font-size: 9.5pt;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #0f172a;
            position: relative;
            display: inline-block;
        }
        .cakupan-title::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 28px;
            height: 3px;
            background: #10b981;
            border-radius: 2px;
        }

        .cakupan-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-top: 6px;
        }
        .cakupan-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            border-left: 3.5px solid #006ebc;
        }
        .cakupan-card-num {
            font-size: 11pt;
            font-weight: 800;
            color: #006ebc;
            line-height: 1;
            margin-bottom: 4px;
        }
        .cakupan-card-title {
            font-size: 8.5pt;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 3px;
        }
        .cakupan-card-desc {
            font-size: 7.2pt;
            line-height: 1.4;
            color: #64748b;
        }

        .cover-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
            margin-top: 6px;
        }
        .footer-team {
            font-size: 8pt;
            font-weight: 600;
            color: #475569;
        }
        .footer-shs {
            font-size: 8.5pt;
            font-weight: 800;
            color: #006ebc;
            letter-spacing: 0.5px;
        }

        /* 2. PROPOSAL-STYLE STRUCTURED TABLE OF CONTENTS (PAGE 2) */
        .toc-page-container {
            width: 100%;
            page-break-after: always;
            padding-top: 4px;
        }
        .toc-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .toc-main-heading {
            font-size: 12pt;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .toc-col-label {
            font-size: 8pt;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .toc-list {
            display: flex;
            flex-direction: column;
            gap: 1.8px;
        }
        .toc-item {
            display: flex;
            align-items: baseline;
            width: 100%;
            line-height: 1.25;
        }
        .toc-item.toc-bab {
            font-size: 8.2pt;
            font-weight: 700;
            color: #0f172a;
            margin-top: 3.5px;
            padding-bottom: 0px;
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
            font-size: 7.5pt;
            font-weight: 500;
            color: #334155;
            padding-left: 14px;
        }
        .toc-item.toc-sub .toc-title {
            color: #334155;
        }
        .toc-title {
            flex-shrink: 0;
            max-width: 84%;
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
            top: -2px;
        }
        .toc-page {
            flex-shrink: 0;
            font-size: 8pt;
            font-weight: 600;
            color: #475569;
            text-align: right;
            min-width: 18px;
        }

        /* 3. ENTERPRISE TYPOGRAPHY & CHAPTER SECTIONS */
        .chapter-break {
            page-break-before: always;
        }
        h1 {
            color: #0f172a;
            font-size: 16pt;
            font-weight: 800;
            border-bottom: 2.5px solid #006ebc;
            padding-bottom: 6px;
            margin-top: 0;
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        h2 {
            color: #0f172a;
            font-size: 12.5pt;
            font-weight: 800;
            border-left: 4px solid #006ebc;
            padding-left: 10px;
            margin-top: 18px;
            margin-bottom: 12px;
            background: #f8fafc;
            padding-top: 4px;
            padding-bottom: 4px;
            letter-spacing: 0.3px;
        }
        h3 {
            color: #1e3a8a;
            font-size: 10.5pt;
            font-weight: 700;
            margin-top: 14px;
            margin-bottom: 6px;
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
            border: 0;
            height: 1px;
            background: #e2e8f0;
            margin: 14px 0;
        }

        /* 4. TABLES & DATA MATRICES */
        .doc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin: 10px 0 14px 0;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            page-break-inside: avoid;
        }
        .doc-table th {
            background: #0f172a;
            color: #ffffff;
            font-weight: 700;
            text-align: left;
            padding: 7px 10px;
            border: 1px solid #1e293b;
            font-size: 8.2pt;
            letter-spacing: 0.3px;
        }
        .doc-table td {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            color: #334155;
        }
        .doc-table tr:nth-child(even) {
            background: #f8fafc;
        }

        /* 5. CALLOUT BOXES */
        .callout {
            border-radius: 6px;
            padding: 8px 12px;
            margin: 10px 0;
            font-size: 8.5pt;
            page-break-inside: avoid;
        }
        .callout-note {
            background: #eff6ff;
            border-left: 3.5px solid #2563eb;
            color: #1e40af;
        }
        .callout-tip {
            background: #f0fdf4;
            border-left: 3.5px solid #16a34a;
            color: #166534;
        }

        /* 6. DIAGRAM CARD WITH EMBEDDED PRE-RENDERED SVG (ZERO CLIPPING) */
        .diagram-card {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin: 14px 0;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            page-break-inside: avoid;
            overflow: hidden;
        }
        .diagram-card-header {
            background: linear-gradient(90deg, #f8fafc 0%, #f1f5f9 100%);
            border-bottom: 1px solid #e2e8f0;
            padding: 7px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .diagram-card-title {
            font-size: 8.2pt;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .diagram-card-badge {
            background: #0284c7;
            color: #ffffff;
            font-size: 6.8pt;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 12px;
            letter-spacing: 0.5px;
        }
        .diagram-card-body {
            padding: 14px;
            background: #ffffff;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }
        .diagram-card-body svg {
            max-width: 100%;
            height: auto !important;
            display: block;
            margin: 0 auto;
        }
    </style>
</head>
<body>

<!-- PAGE 1: CANVA EXECUTIVE COVER -->
${canvaCoverHtml}

<!-- PAGE 2: PROPOSAL TABLE OF CONTENTS -->
${proposalTOCHtml}

<!-- PAGES 3+: CHAPTERS & EMBEDDED DIAGRAMS -->
<div class="chapters-container">
${bodyHtml}
</div>

</body>
</html>
`;

fs.writeFileSync(htmlPath, fullHtml, 'utf8');
console.log('Saved Printable HTML:', htmlPath);

console.log('--- 4. COMPILING FULL ENTERPRISE PDF VIA MICROSOFT EDGE ---');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const cmd = `"${edgePath}" --headless --no-sandbox --disable-gpu --user-data-dir="C:\\Users\\ITDEV01\\AppData\\Local\\Temp\\edge_enterprise_tmp" --print-to-pdf="${pdfPath}" "file:///${htmlPath.replace(/\\/g, '/')}"`;

execSync(cmd);
const pdfStat = fs.statSync(pdfPath);
console.log(`SUCCESS! Complete Enterprise PDF generated: ${pdfPath} (${pdfStat.size} bytes)`);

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
        if (p.length > 0) {
            return `<p>${p.replace(/\n/g, '<br/>')}</p>`;
        }
        return '';
    }).join('\n\n');

    return html;
}
