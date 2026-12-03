const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/manual-book-assignment-jabatan';
const enterpriseAssetsDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/assets';
const diagramsDir = path.join(baseDir, 'diagrams');
const localAssetsDir = path.join(baseDir, 'assets');

const pdfPath = path.join(baseDir, 'MANUAL_BOOK_PEMBUATAN_ASSIGNMENT_JABATAN.pdf');
const docPath = path.join(baseDir, 'MANUAL_BOOK_PEMBUATAN_ASSIGNMENT_JABATAN.doc');
const htmlPath = path.join(baseDir, 'printable_manual_book.html');
const mdPath = path.join(baseDir, 'MANUAL_BOOK_PEMBUATAN_ASSIGNMENT_JABATAN.md');

console.log('--- 1. MEMUAT ASSETS & LOGO RESMI ---');
const logoDanantaraBase64 = fs.readFileSync(path.join(enterpriseAssetsDir, 'logo_danantara_indonesia.png')).toString('base64');
const logoSHSBase64 = fs.readFileSync(path.join(enterpriseAssetsDir, 'logo_sang_hyang_seri_persero.png')).toString('base64');

console.log('--- 2. MEMUAT 8 SCREENSHOT ALUR OPERASIONAL NYATA ---');
const img01Base64 = fs.readFileSync(path.join(localAssetsDir, '01_master_karyawan_tes_bod1.png')).toString('base64');
const img02Base64 = fs.readFileSync(path.join(localAssetsDir, '02_detail_karyawan_tes_bod1.png')).toString('base64');
const img03Base64 = fs.readFileSync(path.join(localAssetsDir, '03_form_assignment_jalur_karyawan.png')).toString('base64');
const img04Base64 = fs.readFileSync(path.join(localAssetsDir, '04_edit_assignment_deaktivasi_pejabat_lama.png')).toString('base64');
const img05Base64 = fs.readFileSync(path.join(localAssetsDir, '05_master_assignment_jabatan_index.png')).toString('base64');
const img06Base64 = fs.readFileSync(path.join(localAssetsDir, '06_form_assignment_jalur_master.png')).toString('base64');
const img07Base64 = fs.readFileSync(path.join(localAssetsDir, '07_modal_ganti_jabatan_navbar.png')).toString('base64');
const img08Base64 = fs.readFileSync(path.join(localAssetsDir, '08_pilih_assignment_awal.png')).toString('base64');

console.log('--- 3. MEMUAT 3 DIAGRAM ALUR SVG (DENGAN BADGE BERJARAK LEGA) ---');
const svg1 = fs.readFileSync(path.join(diagramsDir, '01_alur_penugasan_definitif_avp_it.svg'), 'utf8');
const svg2 = fs.readFileSync(path.join(diagramsDir, '02_alur_multi_assignment_plh_vp_asset.svg'), 'utf8');
const svg3 = fs.readFileSync(path.join(diagramsDir, '03_alur_user_session_switch_navbar.svg'), 'utf8');

console.log('--- 4. MENYUSUN DOKUMEN HTML STANDAR ENTERPRISE ---');

const fullHtml = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Manual Tata Kelola & Pembuatan Assignment Jabatan - PT Sang Hyang Seri</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 14mm 16mm 14mm;
            @bottom-right {
                content: "Halaman " counter(page);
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
            line-height: 1.55;
            font-size: 9pt;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        /* ---------------- CANVA ENTERPRISE COVER ---------------- */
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
            height: 62%;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 40%, #075985 85%, #0c4a6e 100%);
            position: relative;
            padding: 42px 48px;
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
            padding: 8px 20px;
            border-radius: 32px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
            gap: 14px;
        }

        .logo-img-danantara { height: 28px; width: auto; object-fit: contain; }
        .logo-divider { width: 1.5px; height: 22px; background-color: #cbd5e1; }
        .logo-img-shs { height: 26px; width: auto; object-fit: contain; }

        .cover-edition {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(8px);
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 8.5pt;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #f8fafc;
        }

        .cover-title-area {
            z-index: 2;
            margin-top: 10px;
            margin-bottom: 20px;
        }

        .cover-badge-category {
            display: inline-block;
            background: #f59e0b;
            color: #000000;
            font-size: 8pt;
            font-weight: 800;
            padding: 4px 12px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 12px;
        }

        .cover-main-title {
            font-size: 26pt;
            font-weight: 800;
            line-height: 1.15;
            margin: 0 0 10px 0;
            letter-spacing: -0.5px;
            color: #ffffff;
        }

        .cover-subtitle {
            font-size: 12.5pt;
            font-weight: 400;
            line-height: 1.45;
            color: #e0f2fe;
            margin: 0;
            max-width: 92%;
        }

        .cover-bottom-white {
            height: 38%;
            background: #ffffff;
            padding: 36px 48px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .cover-meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .meta-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
        }

        .meta-label {
            font-size: 7.5pt;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .meta-value {
            font-size: 9.5pt;
            font-weight: 700;
            color: #0f172a;
        }

        .cover-footer-text {
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
            display: flex;
            justify-content: space-between;
            font-size: 8pt;
            color: #94a3b8;
        }

        /* ---------------- DAFTAR ISI ---------------- */
        .toc-title {
            font-size: 16pt;
            font-weight: 800;
            color: #0f172a;
            border-bottom: 2px solid #0284c7;
            padding-bottom: 8px;
            margin-top: 10px;
            margin-bottom: 18px;
        }

        .toc-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .toc-item {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            padding: 6px 0;
            border-bottom: 1px dotted #cbd5e1;
            font-size: 8.5pt;
        }

        .toc-item strong {
            color: #0369a1;
        }

        .toc-page-num {
            font-family: 'Consolas', monospace;
            font-weight: 700;
            color: #64748b;
        }

        /* ---------------- KONTEN UTAMA ---------------- */
        .page-break {
            page-break-after: always;
            padding-top: 4px;
        }

        h2.bab-heading {
            font-size: 14pt;
            font-weight: 800;
            color: #0369a1;
            border-bottom: 1.5px solid #e2e8f0;
            padding-bottom: 6px;
            margin-top: 12px;
            margin-bottom: 12px;
        }

        h3.section-heading {
            font-size: 10.5pt;
            font-weight: 700;
            color: #0f172a;
            margin-top: 14px;
            margin-bottom: 6px;
        }

        p {
            margin: 0 0 8px 0;
            font-size: 9pt;
            color: #334155;
            line-height: 1.5;
        }

        .card-enterprise {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        .card-alert-info {
            background: #f0f9ff;
            border-left: 4px solid #0284c7;
            border-top: 1px solid #bae6fd;
            border-right: 1px solid #bae6fd;
            border-bottom: 1px solid #bae6fd;
            border-radius: 6px;
            padding: 10px 14px;
            margin: 10px 0;
            font-size: 8.5pt;
            color: #0369a1;
        }

        .card-alert-warning {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
            border-top: 1px solid #fde68a;
            border-right: 1px solid #fde68a;
            border-bottom: 1px solid #fde68a;
            border-radius: 6px;
            padding: 10px 14px;
            margin: 10px 0;
            font-size: 8.5pt;
            color: #92400e;
        }

        .card-alert-success {
            background: #f0fdf4;
            border-left: 4px solid #10b981;
            border-top: 1px solid #bbf7d0;
            border-right: 1px solid #bbf7d0;
            border-bottom: 1px solid #bbf7d0;
            border-radius: 6px;
            padding: 10px 14px;
            margin: 10px 0;
            font-size: 8.5pt;
            color: #166534;
        }

        /* ---------------- STEP BADGE DENGAN JARAK LEGA ---------------- */
        .step-row {
            display: flex;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .step-badge {
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #0284c7;
            color: #ffffff;
            font-weight: 800;
            font-size: 11pt;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 18px; /* MARGIN LEBAR / TIDAK NEMPEL TEXT */
            margin-top: 2px;
            box-shadow: 0 2px 5px rgba(2, 132, 199, 0.35);
        }

        .step-badge.warning {
            background: #ef4444;
            box-shadow: 0 2px 5px rgba(239, 68, 68, 0.35);
        }

        .step-badge.success {
            background: #10b981;
            box-shadow: 0 2px 5px rgba(16, 185, 129, 0.35);
        }

        .step-body {
            flex-grow: 1;
        }

        .step-title {
            font-size: 9.5pt;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 3px;
        }

        .step-desc {
            font-size: 8.5pt;
            color: #475569;
            line-height: 1.45;
        }

        /* ---------------- MOCKUP & ACTION PIN STYLES ---------------- */
        .mockup-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin: 10px 0 14px 0;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(15,23,42,0.06);
            page-break-inside: avoid;
        }

        .mockup-header {
            background: #f1f5f9;
            border-bottom: 1px solid #e2e8f0;
            padding: 7px 12px;
            font-size: 8pt;
            font-weight: 700;
            color: #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .mockup-header-title {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #0f172a;
        }

        .mockup-header-badge {
            background: #e0f2fe;
            color: #0369a1;
            font-size: 7pt;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
        }

        .mockup-body {
            padding: 8px;
            background: #f8fafc;
            text-align: center;
        }

        .mockup-img-wrapper {
            position: relative;
            width: 100%;
            margin: 0 auto;
            overflow: hidden;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
        }

        .mockup-img-wrapper img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* Clean Circular Action Pins (Bulat Merah 3D) */
        .action-pin {
            position: absolute;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
            color: #ffffff;
            font-weight: 800;
            font-size: 8.5pt;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 0 2px #ffffff, 0 2px 6px rgba(0,0,0,0.4);
            transform: translate(-50%, -50%);
            z-index: 10;
            user-select: none;
        }

        .pin-legend-grid {
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 8px 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            text-align: left;
        }

        .pin-legend-header {
            font-size: 7.5pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0284c7;
            margin-bottom: 2px;
        }

        .pin-legend-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 8pt;
            line-height: 1.4;
            color: #334155;
        }

        .pin-legend-num {
            flex-shrink: 0;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #ef4444;
            color: #ffffff;
            font-weight: 800;
            font-size: 7.5pt;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 1px;
        }

        .pin-legend-text {
            flex-grow: 1;
        }

        /* ---------------- DIAGRAM BOX ---------------- */
        .diagram-box {
            text-align: center;
            margin: 12px 0;
            padding: 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            page-break-inside: avoid;
        }

        .diagram-box svg {
            max-width: 98% !important;
            height: auto !important;
            display: block;
            margin: 0 auto;
        }

        .diagram-caption {
            font-size: 7.5pt;
            font-weight: 700;
            color: #64748b;
            margin-top: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ---------------- TABEL PROFIL DATA ---------------- */
        table.table-custom {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
            margin-bottom: 10px;
        }

        table.table-custom th {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }

        table.table-custom td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            color: #334155;
        }

        .badge-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 12px;
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: #e0f2fe; color: #075985; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

<!-- ================= CANVA ENTERPRISE COVER ================= -->
<div class="canva-cover-page">
    <div class="cover-top-blue">
        <div class="bg-circle-1"></div>
        <div class="bg-circle-2"></div>
        
        <div class="cover-header-row">
            <div class="logo-capsule">
                <img src="data:image/png;base64,${logoDanantaraBase64}" class="logo-img-danantara" alt="Danantara">
                <div class="logo-divider"></div>
                <img src="data:image/png;base64,${logoSHSBase64}" class="logo-img-shs" alt="Sang Hyang Seri">
            </div>
            <div class="cover-edition">EDISI ENTERPRISE 2026</div>
        </div>

        <div class="cover-title-area">
            <div class="cover-badge-category">STANDARD OPERATING PROCEDURE (SOP)</div>
            <h1 class="cover-main-title">PANDUAN PEMBUATAN<br>ASSIGNMENT JABATAN</h1>
            <p class="cover-subtitle">Tata Kelola Penugasan Struktural Definitif &amp; Multi-Assignment (Plh/Plt) Berbasis Single Source of Truth (SSOT) pada Sistem Informasi Persuratan Digital (SIPADI)</p>
        </div>
    </div>

    <div class="cover-bottom-white">
        <div class="cover-meta-grid">
            <div class="meta-card">
                <div class="meta-label">Institusi</div>
                <div class="meta-value">PT Sang Hyang Seri</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Holding / Induk</div>
                <div class="meta-value">Danantara Indonesia</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Sasaran Pengguna</div>
                <div class="meta-value">Superadmin, Corporate Secretary &amp; Tim IT</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Lingkungan Sistem</div>
                <div class="meta-value">SIPADI v1.1 Enterprise</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Sampel Studi Kasus</div>
                <div class="meta-value">Pegawai TES BOD 1 (ID: 910)</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Tanggal Terbit</div>
                <div class="meta-value">24 November 2026</div>
            </div>
        </div>

        <div class="cover-footer-text">
            <span>SIPADI Enterprise Architecture • Dokumen Resmi Tata Kelola Master Data Organisasi</span>
            <span>PT Sang Hyang Seri © 2026</span>
        </div>
    </div>
</div>

<!-- ================= DAFTAR ISI ================= -->
<div class="page-break">
    <h1 class="toc-title">DAFTAR ISI MANUAL BOOK</h1>
    <p style="font-size: 8.5pt; color: #64748b; margin-bottom: 14px;">Buku manual ini disusun secara sistematis sebagai acuan kerja Superadmin dan Corporate Secretary dalam mengelola penugasan jabatan definitif dan penugasan rangkap (Plh/Plt) tanpa memicu bentrok data struktural.</p>

    <ul class="toc-list">
        <li class="toc-item">
            <span><strong>BAB 1: FONDAASI ARSITEKTUR &amp; PRINSIP MULTI-ASSIGNMENT SIPADI</strong></span>
            <span class="toc-page-num">Hal. 3</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>1.1 Konsep Single Source of Truth (SSOT) vs Data Karyawan Tradisional</span>
            <span class="toc-page-num">Hal. 3</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>1.2 Aturan Baku Penugasan Definitif vs Wewenang Rangkap (Plh/Plt)</span>
            <span class="toc-page-num">Hal. 3</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>1.3 Dua Alur Penambahan Assignment: Jalur Profil Karyawan vs Jalur Master Data</span>
            <span class="toc-page-num">Hal. 4</span>
        </li>

        <li class="toc-item">
            <span><strong>BAB 2: SKENARIO 1 — PENETAPAN JABATAN DEFINITIF (AVP IT)</strong></span>
            <span class="toc-page-num">Hal. 5</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>2.1 Prasyarat: Pengakhiran Penugasan Pejabat Lama (Alvia Nur Prasetyo, ID #44)</span>
            <span class="toc-page-num">Hal. 5</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>2.2 Jalur 1: Penambahan via Menu Detail Master Karyawan (Terkunci Otomatis)</span>
            <span class="toc-page-num">Hal. 6</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>2.3 Jalur 2: Penambahan Langsung via Menu Master Assignment Jabatan</span>
            <span class="toc-page-num">Hal. 8</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>2.4 Matriks Perbandingan Efisiensi &amp; Risiko: Jalur 1 vs Jalur 2</span>
            <span class="toc-page-num">Hal. 9</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>2.5 Diagram Flowchart Penetapan Jabatan Definitif (Diagram 2.1)</span>
            <span class="toc-page-num">Hal. 9</span>
        </li>

        <li class="toc-item">
            <span><strong>BAB 3: SKENARIO 2 — PENAMBAHAN MULTI-ASSIGNMENT (PLH. VP ASSET &amp; IT)</strong></span>
            <span class="toc-page-num">Hal. 10</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>3.1 Verifikasi &amp; Penonaktifan Plh Lama (Jika Ada) tanpa Mengganggu Pejabat Definitif</span>
            <span class="toc-page-num">Hal. 10</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>3.2 Formulir Konfigurasi Plh: TMT Berlaku &amp; Legalitas Surat Perintah Tugas</span>
            <span class="toc-page-num">Hal. 10</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>3.3 Diagram Flowchart Multi-Assignment Plh Bebas Konflik (Diagram 3.1)</span>
            <span class="toc-page-num">Hal. 11</span>
        </li>

        <li class="toc-item">
            <span><strong>BAB 4: VERIFIKASI SISI PENGGUNA (ROLE SWITCHER &amp; TTE RESMI)</strong></span>
            <span class="toc-page-num">Hal. 12</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>4.1 Sesi Login &amp; Layar Transisi "Pilih Assignment Aktif"</span>
            <span class="toc-page-num">Hal. 12</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>4.2 Modal "Ganti Jabatan" pada Header Navbar Cepat tanpa Logout</span>
            <span class="toc-page-num">Hal. 13</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>4.3 Notifikasi Sukses Instan &amp; Legalitas TTE Naskah Sah Plh</span>
            <span class="toc-page-num">Hal. 13</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>4.4 Diagram Interaksi Pengguna &amp; Tanda Tangan Elektronik (Diagram 4.1)</span>
            <span class="toc-page-num">Hal. 14</span>
        </li>

        <li class="toc-item">
            <span><strong>BAB 5: SOP &amp; PANDUAN PENCEGAHAN MASALAH SUPERADMIN</strong></span>
            <span class="toc-page-num">Hal. 15</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>5.1 Prosedur Pengakhiran Masa Plh saat Pejabat Definitif Kembali Aktif</span>
            <span class="toc-page-num">Hal. 15</span>
        </li>
        <li class="toc-item" style="padding-left: 18px;">
            <span>5.2 Otomasi Reassignment Engine: Bebas Deadlock Naskah Menunggu TTE</span>
            <span class="toc-page-num">Hal. 15</span>
        </li>
    </ul>

    <div class="card-alert-info" style="margin-top: 18px;">
        <strong>CATATAN REGULASI SISTEM:</strong><br>
        Seluruh alur penugasan yang dijelaskan dalam buku manual ini mengacu pada arsitektur SIPADI Enterprise 2026. Penerapan assignment jabatan tunduk pada prinsip Single Source of Truth (SSOT), di mana mutasi struktural dan penugasan rangkap diatur terpusat melalui tabel <code>tb_jabatan_assignment</code>.
    </div>
</div>

<!-- ================= BAB 1 ================= -->
<div class="page-break">
    <h2 class="bab-heading">BAB 1: FONDAASI ARSITEKTUR &amp; PRINSIP MULTI-ASSIGNMENT SIPADI</h2>

    <h3 class="section-heading">1.1 Konsep Single Source of Truth (SSOT) vs Data Karyawan Tradisional</h3>
    <p>Dalam sistem persuratan tradisional, data jabatan pegawai disimpan langsung sebagai kolom tetap di tabel karyawan (<code>tb_karyawan.jabatan_id</code>). Pendekatan lawas ini memiliki kelemahan fatal:</p>
    <ul>
        <li>Tidak mendukung penugasan rangkap (Pelaksana Harian / Pelaksana Tugas) tanpa menimpa (*overwrite*) jabatan definitif.</li>
        <li>Riwayat mutasi dan rotasi hilang (*lost history*) saat data jabatan diubah.</li>
        <li>Timbulnya surat yang "tersesat" saat pejabat diganti karena relasi foreign key surat mengarah ke identitas karyawan lama.</li>
    </ul>

    <p>Pada <strong>SIPADI Enterprise 2026</strong>, tata kelola jabatan menggunakan arsitektur modern berbasis <strong>Single Source of Truth (SSOT)</strong> melalui tabel relasional <code>tb_jabatan_assignment</code>. Kolom pada <code>tb_karyawan</code> (seperti <code>current_assignment_id</code>, <code>jabatan_id</code>, dan <code>lvjabatan_id</code>) bertindak sebagai <em>cache denormalisasi otomatis</em> yang diselaraskan secara *real-time* oleh event listener sistem setiap kali ada perubahan pada penugasan aktif.</p>

    <h3 class="section-heading">1.2 Aturan Baku Penugasan Definitif vs Wewenang Rangkap (Plh/Plt)</h3>
    <div class="card-enterprise">
        <table class="table-custom" style="margin-bottom: 0;">
            <thead>
                <tr>
                    <th style="width: 20%;">Parameter</th>
                    <th style="width: 40%;">Penugasan Definitif</th>
                    <th style="width: 40%;">Penugasan Rangkap (Plh / Plt)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Sifat Jabatan</strong></td>
                    <td>Jabatan struktural pokok/primer pegawai.</td>
                    <td>Penugasan sekunder/pendamping sementara.</td>
                </tr>
                <tr>
                    <td><strong>Batasan Kursi</strong></td>
                    <td><strong>Maksimal 1 orang per kursi jabatan</strong> (kursi tidak boleh diduduki 2 pejabat definitif aktif sekaligus).</td>
                    <td>Dapat berdampingan dengan pejabat definitif yang sedang berhalangan.</td>
                </tr>
                <tr>
                    <td><strong>Jumlah per Pegawai</strong></td>
                    <td>1 Pegawai hanya memiliki <strong>1 Jabatan Definitif aktif</strong>.</td>
                    <td>1 Pegawai dapat memegang penugasan rangkap sesuai SK Direksi/Manajemen.</td>
                </tr>
                <tr>
                    <td><strong>Masa Berlaku</strong></td>
                    <td>Berlaku sejak TMT Mulai hingga mutasi/pensiun (tanpa tanggal berakhir tetap).</td>
                    <td>Wajib memiliki jangka waktu tertentu (TMT Mulai s.d. TMT Selesai).</td>
                </tr>
                <tr>
                    <td><strong>Titel pada TTE</strong></td>
                    <td>Contoh: <code>AVP Information Technology</code> (tanpa embel-embel definitif).</td>
                    <td>Contoh: <code>Plh. VP Asset &amp; Information Technology</code>.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <h3 class="section-heading">1.3 Dua Alur Penambahan Assignment pada SIPADI Enterprise</h3>
    <p>Superadmin memiliki <strong>dua jalur resmi</strong> dalam menambahkan penugasan jabatan baru ke dalam sistem:</p>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 8px;">
        <div style="background: #f0f9ff; border: 1.5px solid #0284c7; border-radius: 8px; padding: 10px 12px;">
            <strong style="color: #0369a1; font-size: 8.5pt;"><i class="fas fa-user-check"></i> JALUR 1: Lewat Detail Master Karyawan</strong>
            <p style="font-size: 8pt; margin-top: 4px; color: #334155;">
                Superadmin membuka menu <strong>Data Karyawan</strong> &gt; cari target &gt; klik <strong>Detail Karyawan</strong> &gt; klik <strong>+ Tambah Assignment</strong>.<br>
                <em>Karakteristik:</em> Nama karyawan otomatis terkunci (readonly). Sangat aman dari risiko salah pilih orang.
            </p>
        </div>
        <div style="background: #fdf4ff; border: 1.5px solid #a855f7; border-radius: 8px; padding: 10px 12px;">
            <strong style="color: #7e22ce; font-size: 8.5pt;"><i class="fas fa-sitemap"></i> JALUR 2: Langsung di Master Assignment Jabatan</strong>
            <p style="font-size: 8pt; margin-top: 4px; color: #334155;">
                Superadmin membuka menu <strong>Assignment Jabatan</strong> &gt; klik <strong>+ Tambah Assignment</strong> di pojok kanan atas &gt; pilih pegawai via dropdown.<br>
                <em>Karakteristik:</em> Fleksibel untuk penugasan lintas pegawai secara massal.
            </p>
        </div>
    </div>
</div>

<!-- ================= BAB 2 ================= -->
<div class="page-break">
    <h2 class="bab-heading">BAB 2: SKENARIO 1 — PENETAPAN JABATAN DEFINITIF (AVP IT)</h2>

    <p>Pada skenario studi kasus ini, pegawai <strong>TES BOD 1 (ID: 910, NIK: 999002)</strong> yang semula belum memiliki penugasan aktif (tampil <code>-</code> pada tabel) akan ditetapkan menjadi pejabat definitif <strong>AVP Information Technology</strong> pada Divisi Asset &amp; Information Technology (ID Jabatan: <code>86</code>).</p>

    <!-- 2.1 PRASYARAT -->
    <h3 class="section-heading">2.1 Prasyarat Wajib: Pengakhiran / Penonaktifan Pejabat Lama (Alvia Nur Prasetyo)</h3>
    <div class="card-alert-warning">
        <strong>ATURAN ZERO-CONFLICT JABATAN DEFINITIF:</strong><br>
        Jabatan <em>AVP Information Technology</em> saat ini aktif dipegang oleh <strong>Alvia Nur Prasetyo, S.T.</strong> (Assignment ID: <code>44</code>). Dalam prinsip organisasi dan database SSOT, satu kursi definitif tidak boleh memiliki dua pemegang aktif. Oleh karena itu, penugasan Alvia harus diakhiri terlebih dahulu menjadi <code>Tidak Aktif</code>.
    </div>

    <!-- MOCKUP SCREENSHOT 04 -->
    <div class="mockup-card">
        <div class="mockup-header">
            <div class="mockup-header-title">
                <strong>Tangkapan Layar 2.1:</strong> Formulir Edit Assignment #44 — Deaktivasi Pejabat Lama
            </div>
            <span class="mockup-header-badge">Langkah Prasyarat</span>
        </div>
        <div class="mockup-body">
            <div class="mockup-img-wrapper">
                <img src="data:image/png;base64,${img04Base64}" alt="Deaktivasi Pejabat Lama Alvia Nur Prasetyo">
                
                <!-- Pin 1: Identitas Assignment #44 Alvia -->
                <div class="action-pin" style="top: 22%; left: 35%;">1</div>

                <!-- Pin 2: Dropdown Status Assignment diubah ke Tidak Aktif -->
                <div class="action-pin" style="top: 59%; left: 45%;">2</div>

                <!-- Pin 3: Tombol Simpan Perubahan -->
                <div class="action-pin" style="top: 78%; left: 18%;">3</div>
            </div>
        </div>
        <div class="pin-legend-grid">
            <div class="pin-legend-header">Panduan Tindakan Pengakhiran Pejabat Lama:</div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">1</span>
                <div class="pin-legend-text"><strong>Identitas Assignment Lama:</strong> Pastikan penugasan yang diedit adalah milik <em>Alvia Nur Prasetyo, S.T.</em> pada jabatan AVP Information Technology (Assignment ID: #44).</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">2</span>
                <div class="pin-legend-text"><strong>Ubah Status ke Tidak Aktif:</strong> Pada kolom <em>Status Assignment</em>, ubah pilihan dari <code>Aktif</code> menjadi <code>Tidak Aktif</code>. Kolom tanggal berakhir dapat diisi sesuai tanggal efektif mutasi/serah terima.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">3</span>
                <div class="pin-legend-text"><strong>Simpan Perubahan:</strong> Klik tombol hijau <em>Simpan Perubahan</em>. Kursi AVP IT kini resmi lowong dan siap diisi oleh pejabat definitif baru.</div>
            </div>
        </div>
    </div>
</div>

<!-- ================= BAB 2 (LANJUTAN JALUR 1) ================= -->
<div class="page-break">
    <h3 class="section-heading">2.2 Jalur 1: Penambahan via Menu Detail Master Karyawan (Rekomendasi Utama)</h3>
    <p>Jalur ini merupakan metode yang paling direkomendasikan karena sistem secara cerdas mengunci data karyawan, menghilangkan potensi kekeliruan salah memilih pegawai target.</p>

    <!-- MOCKUP SCREENSHOT 01 -->
    <div class="mockup-card">
        <div class="mockup-header">
            <div class="mockup-header-title">
                <strong>Tangkapan Layar 2.2:</strong> Menu Data Karyawan &amp; Pencarian Profil Target TES BOD 1
            </div>
            <span class="mockup-header-badge">Jalur 1 — Langkah 1</span>
        </div>
        <div class="mockup-body">
            <div class="mockup-img-wrapper">
                <img src="data:image/png;base64,${img01Base64}" alt="Pencarian TES BOD 1 di Master Karyawan">
                
                <!-- Pin 1: Kotak Pencarian -->
                <div class="action-pin" style="top: 46%; left: 88.5%;">1</div>

                <!-- Pin 2: Baris TES BOD 1 -->
                <div class="action-pin" style="top: 66.5%; left: 35%;">2</div>

                <!-- Pin 3: Tombol Detail Mata Biru -->
                <div class="action-pin" style="top: 66.5%; left: 88.5%;">3</div>
            </div>
        </div>
        <div class="pin-legend-grid">
            <div class="pin-legend-header">Panduan Tindakan Pencarian Karyawan:</div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">1</span>
                <div class="pin-legend-text"><strong>Kotak Pencarian:</strong> Masuk ke menu <em>Data Karyawan</em>, lalu ketik kata kunci <code>tes</code> pada kolom pencarian tabel DataTables.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">2</span>
                <div class="pin-legend-text"><strong>Verifikasi Baris Target:</strong> Temukan baris <em>TES BOD 1</em> (ID: 910, NIK: 999002). Terlihat kolom Jabatan Aktif masih kosong (<code>-</code>).</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">3</span>
                <div class="pin-legend-text"><strong>Buka Detail Karyawan:</strong> Klik tombol ikon mata biru (<em>Lihat Detail Karyawan</em>) pada kolom Aksi.</div>
            </div>
        </div>
    </div>

    <!-- MOCKUP SCREENSHOT 02 -->
    <div class="mockup-card">
        <div class="mockup-header">
            <div class="mockup-header-title">
                <strong>Tangkapan Layar 2.3:</strong> Halaman Detail Profil TES BOD 1 &amp; Panel Riwayat Assignment
            </div>
            <span class="mockup-header-badge">Jalur 1 — Langkah 2</span>
        </div>
        <div class="mockup-body">
            <div class="mockup-img-wrapper">
                <img src="data:image/png;base64,${img02Base64}" alt="Halaman Detail Karyawan TES BOD 1">
                
                <!-- Pin 1: Header Profil TES BOD 1 -->
                <div class="action-pin" style="top: 22%; left: 30%;">1</div>

                <!-- Pin 2: Panel Riwayat Assignment -->
                <div class="action-pin" style="top: 72%; left: 25%;">2</div>

                <!-- Pin 3: Tombol + Tambah Assignment -->
                <div class="action-pin" style="top: 72%; left: 91%;">3</div>
            </div>
        </div>
        <div class="pin-legend-grid">
            <div class="pin-legend-header">Panduan Tindakan pada Halaman Detail Karyawan:</div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">1</span>
                <div class="pin-legend-text"><strong>Header Profil:</strong> Memastikan identitas nama <em>TES BOD 1</em> dan status <em>Belum ada jabatan aktif</em>.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">2</span>
                <div class="pin-legend-text"><strong>Panel Riwayat Assignment:</strong> Menampilkan tabel riwayat jabatan (saat ini masih kosong).</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">3</span>
                <div class="pin-legend-text"><strong>Tombol + Tambah Assignment:</strong> Klik tombol biru di pojok kanan kartu untuk membuka formulir penugasan dengan parameter konteks <code>karyawan_id=910</code>.</div>
            </div>
        </div>
    </div>
</div>

<!-- ================= BAB 2 (LANJUTAN FORM JALUR 1 & JALUR 2) ================= -->
<div class="page-break">
    <p>Setelah menekan tombol <strong>+ Tambah Assignment</strong> dari halaman detail karyawan, sistem menampilkan formulir penugasan yang terkunci khusus untuk pegawai tersebut:</p>

    <!-- MOCKUP SCREENSHOT 03 -->
    <div class="mockup-card">
        <div class="mockup-header">
            <div class="mockup-header-title">
                <strong>Tangkapan Layar 2.4:</strong> Formulir Penugasan Definitif dengan Konteks Pegawai Terkunci Otomatis
            </div>
            <span class="mockup-header-badge">Jalur 1 — Langkah 3</span>
        </div>
        <div class="mockup-body">
            <div class="mockup-img-wrapper">
                <img src="data:image/png;base64,${img03Base64}" alt="Formulir Penugasan Terkunci dari Profil">
                
                <!-- Pin 1: Badge Terkunci -->
                <div class="action-pin" style="top: 32%; left: 35%;">1</div>

                <!-- Pin 2: Pilihan Jabatan AVP IT -->
                <div class="action-pin" style="top: 41%; left: 35%;">2</div>

                <!-- Pin 3: Jenis Definitif -->
                <div class="action-pin" style="top: 49%; left: 25%;">3</div>

                <!-- Pin 4: Simpan Penugasan -->
                <div class="action-pin" style="top: 92%; left: 16%;">4</div>

                <!-- Pin 5: Live Panel Kursi -->
                <div class="action-pin" style="top: 40%; left: 85%;">5</div>
            </div>
        </div>
        <div class="pin-legend-grid">
            <div class="pin-legend-header">Panduan Pengisian Formulir Penugasan (Jalur 1):</div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">1</span>
                <div class="pin-legend-text"><strong>Konteks Pegawai Terkunci:</strong> Kolom pegawai otomatis menampilkan <em>TES BOD 1</em> dengan badge gembok hijau <code>Terkunci dari Profil</code>, mencegah salah klik.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">2</span>
                <div class="pin-legend-text"><strong>Pilih Jabatan Target:</strong> Klik dropdown dan pilih <code>AVP Information Technology pada Divisi Asset &amp; Information Technology</code> (ID: 86).</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">3</span>
                <div class="pin-legend-text"><strong>Pilih Jenis Assignment:</strong> Pilih opsi <code>Definitif</code> dengan status <code>Aktif</code> dan isi tanggal Mulai Penugasan (TMT).</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">4</span>
                <div class="pin-legend-text"><strong>Simpan Penugasan:</strong> Klik tombol hijau <em>Simpan Penugasan</em> untuk merampungkan proses penetapan jabatan.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">5</span>
                <div class="pin-legend-text"><strong>Panel Pemegang Kursi Saat Ini:</strong> Memantau live status kursi jabatan di sebelah kanan untuk memastikan kursi lowong.</div>
            </div>
        </div>
    </div>

    <!-- 2.3 JALUR 2 -->
    <h3 class="section-heading">2.3 Jalur 2: Penambahan Langsung via Menu Master Data Assignment Jabatan</h3>
    <p>Sebagai alternatif, Superadmin dapat langsung menambahkan penugasan dari menu utama <strong>Assignment Jabatan</strong> tanpa membuka detail profil karyawan terlebih dahulu:</p>

    <!-- MOCKUP SCREENSHOT 05 -->
    <div class="mockup-card">
        <div class="mockup-header">
            <div class="mockup-header-title">
                <strong>Tangkapan Layar 2.5:</strong> Halaman Master Assignment Jabatan &amp; Tombol Tambah Mandiri
            </div>
            <span class="mockup-header-badge">Jalur 2 — Langkah 1</span>
        </div>
        <div class="mockup-body">
            <div class="mockup-img-wrapper">
                <img src="data:image/png;base64,${img05Base64}" alt="Halaman Index Master Assignment Jabatan">
                
                <!-- Pin 1: Filter Assignment -->
                <div class="action-pin" style="top: 25%; left: 50%;">1</div>

                <!-- Pin 2: Tombol + Tambah Assignment -->
                <div class="action-pin" style="top: 43%; left: 91%;">2</div>
            </div>
        </div>
        <div class="pin-legend-grid">
            <div class="pin-legend-header">Panduan Akses Master Assignment:</div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">1</span>
                <div class="pin-legend-text"><strong>Panel Filter &amp; Monitoring:</strong> Memantau seluruh penugasan pegawai se-korporasi beserta status keaktifannya.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">2</span>
                <div class="pin-legend-text"><strong>Tombol + Tambah Assignment:</strong> Klik tombol biru di pojok kanan kartu untuk membuka formulir penugasan umum.</div>
            </div>
        </div>
    </div>
</div>

<!-- ================= BAB 2 (LANJUTAN JALUR 2 & MATRIKS) ================= -->
<div class="page-break">
    <p>Pada Jalur 2, kolom Pegawai terbuka secara bebas dan dapat dipilih melalui antarmuka pencarian cepat (Selectize searchable dropdown):</p>

    <!-- MOCKUP SCREENSHOT 06 -->
    <div class="mockup-card">
        <div class="mockup-header">
            <div class="mockup-header-title">
                <strong>Tangkapan Layar 2.6:</strong> Formulir Penugasan Mandiri (Pilihan Pegawai Bebas via Dropdown)
            </div>
            <span class="mockup-header-badge">Jalur 2 — Langkah 2</span>
        </div>
        <div class="mockup-body">
            <div class="mockup-img-wrapper">
                <img src="data:image/png;base64,${img06Base64}" alt="Formulir Penugasan Mandiri Jalur Master">
                
                <!-- Pin 1: Dropdown Pilih Karyawan -->
                <div class="action-pin" style="top: 32%; left: 35%;">1</div>

                <!-- Pin 2: Dropdown Jabatan Ditugaskan -->
                <div class="action-pin" style="top: 41%; left: 35%;">2</div>

                <!-- Pin 3: Jenis Assignment -->
                <div class="action-pin" style="top: 49%; left: 25%;">3</div>

                <!-- Pin 4: Tanggal Mulai / Berakhir -->
                <div class="action-pin" style="top: 57%; left: 35%;">4</div>

                <!-- Pin 5: Live Panel Kursi -->
                <div class="action-pin" style="top: 40%; left: 85%;">5</div>
            </div>
        </div>
        <div class="pin-legend-grid">
            <div class="pin-legend-header">Panduan Pengisian Formulir Penugasan Mandiri (Jalur 2):</div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">1</span>
                <div class="pin-legend-text"><strong>Pilih Karyawan via Dropdown:</strong> Ketik nama <code>TES BOD 1</code> atau NIK <code>999002</code> pada kolom dropdown untuk memilih pegawai target.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">2</span>
                <div class="pin-legend-text"><strong>Pilih Jabatan Ditugaskan:</strong> Ketik dan pilih jabatan target struktural.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">3</span>
                <div class="pin-legend-text"><strong>Pilih Jenis Penugasan:</strong> Tentukan jenis penugasan (Definitif atau Plh/Plt).</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">4</span>
                <div class="pin-legend-text"><strong>Periode Penugasan (TMT):</strong> Tentukan tanggal mulai penugasan dan centang opsi tanpa batas berakhir jika definitif.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">5</span>
                <div class="pin-legend-text"><strong>Panel Pemegang Kursi Saat Ini:</strong> Memantau pejabat yang sedang menduduki kursi target guna menghindari konflik.</div>
            </div>
        </div>
    </div>

    <!-- 2.4 MATRIKS PERBANDINGAN -->
    <h3 class="section-heading">2.4 Matriks Perbandingan Efisiensi: Jalur 1 vs Jalur 2</h3>
    <div class="card-enterprise">
        <table class="table-custom" style="margin-bottom: 0;">
            <thead>
                <tr>
                    <th style="width: 25%;">Aspek Operasional</th>
                    <th style="width: 37%;">Jalur 1: Detail Master Karyawan</th>
                    <th style="width: 38%;">Jalur 2: Menu Master Assignment</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Penguncian Pegawai</strong></td>
                    <td><span class="badge-pill badge-success">Otomatis Terkunci (Readonly)</span><br>Bebas salah pilih profil karyawan.</td>
                    <td><span class="badge-pill badge-warning">Terbuka / Manual</span><br>Harus memilih via dropdown pencarian.</td>
                </tr>
                <tr>
                    <td><strong>Visibilitas Riwayat</strong></td>
                    <td>Superadmin dapat melihat riwayat jabatan lama sebelum membuat yang baru.</td>
                    <td>Hanya melihat tabel global seluruh penugasan korporasi.</td>
                </tr>
                <tr>
                    <td><strong>Kasus Penggunaan Terbaik</strong></td>
                    <td>Pengangkatan pegawai baru atau penyesuaian profil karyawan individual.</td>
                    <td>Perekaman massal lintas divisi atau pengisian penugasan Plh cepat.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 2.5 DIAGRAM 2.1 -->
    <h3 class="section-heading">2.5 Diagram Flowchart Penetapan Jabatan Definitif AVP IT</h3>
    <div class="diagram-box">
        ${svg1}
        <div class="diagram-caption">DIAGRAM 2.1: FLOWCHART LANGKAH-DEMI-LANGKAH PENETAPAN JABATAN DEFINITIF AVP IT</div>
    </div>
</div>

<!-- ================= BAB 3 ================= -->
<div class="page-break">
    <h2 class="bab-heading">BAB 3: SKENARIO 2 — PENAMBAHAN MULTI-ASSIGNMENT (PLH. VP ASSET &amp; IT)</h2>

    <p>Pada skenario kedua, pegawai <strong>TES BOD 1</strong> yang telah menjabat definitif sebagai AVP IT, diberikan penugasan tambahan sebagai <strong>Pelaksana Harian (Plh) VP Asset &amp; Information Technology</strong> (misal karena pejabat definitif sedang cuti tahunan atau dinas luar).</p>

    <h3 class="section-heading">3.1 Verifikasi &amp; Penonaktifan Plh Lama (Jika Ada)</h3>
    <div class="card-alert-info">
        <strong>PRINSIP PEJABAT DEFINITIF TETAP AMAN:</strong><br>
        Berbeda dengan penetapan jabatan definitif, dalam penugasan Plh:
        <ul>
            <li>Penugasan Pejabat Definitif eksisting (<strong>Isma Rezza Indrata, S.E.</strong>) <strong>TIDAK BOLEH DINONAKTIFKAN</strong>. Status definitif Isma tetap aktif di sistem.</li>
            <li>Jika sebelumnya ada pegawai lain yang ditunjuk sebagai Plh pada posisi tersebut dan masa tugasnya telah berakhir, barulah penugasan Plh lama tersebut diubah menjadi <code>Tidak Aktif</code>.</li>
            <li>Sistem SIPADI Enterprise secara otomatis mengizinkan seorang pegawai memegang jabatan primer (Definitif) dan jabatan sekunder (Plh) secara bersamaan (<code>allowsConcurrentAssignments = true</code>).</li>
        </ul>
    </div>

    <h3 class="section-heading">3.2 Tata Cara Penambahan Multi-Assignment Plh</h3>
    <div class="card-enterprise">
        <!-- STEP 1 DENGAN BADGE BERJARAK LEGA -->
        <div class="step-row">
            <div class="step-badge warning">1</div>
            <div class="step-body">
                <div class="step-title">Verifikasi Status Kursi Jabatan Target</div>
                <div class="step-desc">
                    1. Buka menu <strong>Master Data &gt; Assignment Jabatan</strong>.<br>
                    2. Filter pada jabatan <em>VP Asset &amp; Information Technology</em>.<br>
                    3. Pastikan tidak ada penugasan Plh aktif lain yang tanggalnya bertubrukan.
                </div>
            </div>
        </div>

        <!-- STEP 2 DENGAN BADGE BERJARAK LEGA -->
        <div class="step-row">
            <div class="step-badge">2</div>
            <div class="step-body">
                <div class="step-title">Akses Formulir Tambah Assignment (Jalur 1 atau Jalur 2)</div>
                <div class="step-desc">
                    Superadmin dapat membuka profil TES BOD 1 di Data Karyawan (Jalur 1) atau langsung klik tombol <strong>+ Tambah Assignment</strong> pada Master Assignment (Jalur 2) dan memilih TES BOD 1.
                </div>
            </div>
        </div>

        <!-- STEP 3 DENGAN BADGE BERJARAK LEGA -->
        <div class="step-row">
            <div class="step-badge success">3</div>
            <div class="step-body">
                <div class="step-title">Konfigurasi Formulir Plh &amp; Legalitas Surat Perintah</div>
                <div class="step-desc">
                    Isi formulir dengan ketentuan khusus penugasan Plh:<br>
                    • <strong>Pilih Jabatan:</strong> <code>VP Asset &amp; Information Technology</code> (ID: 1058 / 981)<br>
                    • <strong>Jenis Assignment:</strong> Pilih <span class="badge-pill badge-warning">Plh.</span> (Pelaksana Harian)<br>
                    • <strong>Status Assignment:</strong> <code>Aktif</code><br>
                    • <strong>Masa Penugasan (TMT):</strong> <strong>Wajib</strong> mengisi rentang <strong>Mulai Penugasan</strong> dan <strong>Berakhir Penugasan</strong> sesuai tanggal surat tugas.<br>
                    • <strong>Dokumen SK:</strong> Masukkan nomor Surat Perintah Tugas dan unggah berkas legalitas format PDF.<br>
                    • Klik tombol hijau <strong>Simpan Penugasan</strong>.
                </div>
            </div>
        </div>
    </div>

    <div class="card-alert-success">
        <strong>STATUS AKHIR PEGAWAI TES BOD 1:</strong><br>
        Setelah penugasan Plh disimpan, pegawai TES BOD 1 kini sah memiliki <strong>2 Penugasan Aktif Sekaligus</strong>:<br>
        1. <strong>AVP Information Technology</strong> (Jenis: <em>Definitif</em> - Jabatan Primer Pokok)<br>
        2. <strong>VP Asset &amp; Information Technology</strong> (Jenis: <em>Plh.</em> - Wewenang Sekunder Terjadwal)
    </div>

    <!-- 3.3 DIAGRAM 3.1 -->
    <h3 class="section-heading">3.3 Diagram Flowchart Multi-Assignment Plh Bebas Konflik</h3>
    <div class="diagram-box">
        ${svg2}
        <div class="diagram-caption">DIAGRAM 3.1: FLOWCHART PENAMBAHAN MULTI-ASSIGNMENT PLH TANPA MERUSAK JABATAN DEFINITIF</div>
    </div>
</div>

<!-- ================= BAB 4 ================= -->
<div class="page-break">
    <h2 class="bab-heading">BAB 4: VERIFIKASI SISI PENGGUNA (ROLE SWITCHER &amp; TTE RESMI)</h2>

    <p>Setelah Superadmin berhasil menetapkan penugasan multi-assignment, berikut adalah pembuktian antarmuka yang dialami oleh pegawai <strong>TES BOD 1</strong> saat login dan bekerja:</p>

    <!-- 4.1 LOGIN TRANSISI -->
    <h3 class="section-heading">4.1 Sesi Login &amp; Layar Transisi "Pilih Jabatan Aktif"</h3>
    <p>Ketika akun <code>TES BOD 1</code> melakukan login, sistem secara otomatis mendeteksi lebih dari satu penugasan aktif dan menyajikan layar transisi pemilihan peran:</p>

    <!-- MOCKUP SCREENSHOT 08 -->
    <div class="mockup-card">
        <div class="mockup-header">
            <div class="mockup-header-title">
                <strong>Tangkapan Layar 4.1:</strong> Layar Transisi "Pilih Jabatan Aktif" Tepat Setelah Login
            </div>
            <span class="mockup-header-badge">Role Selection UI</span>
        </div>
        <div class="mockup-body">
            <div class="mockup-img-wrapper">
                <img src="data:image/png;base64,${img08Base64}" alt="Layar Pilih Assignment Awal">
                
                <!-- Pin 1: Kartu Pilihan Definitif AVP IT -->
                <div class="action-pin" style="top: 45%; left: 35%;">1</div>

                <!-- Pin 2: Kartu Pilihan Plh VP Asset & IT -->
                <div class="action-pin" style="top: 45%; left: 65%;">2</div>

                <!-- Pin 3: Tombol Lanjutkan ke Dashboard -->
                <div class="action-pin" style="top: 70%; left: 50%;">3</div>
            </div>
        </div>
        <div class="pin-legend-grid">
            <div class="pin-legend-header">Panduan Pemilihan Peran Awal:</div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">1</span>
                <div class="pin-legend-text"><strong>Kartu Penugasan Definitif:</strong> Menampilkan pilihan bekerja sebagai <em>AVP Information Technology</em>.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">2</span>
                <div class="pin-legend-text"><strong>Kartu Penugasan Plh:</strong> Menampilkan pilihan bekerja sebagai <em>Plh. VP Asset &amp; Information Technology</em>.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">3</span>
                <div class="pin-legend-text"><strong>Tombol Lanjutkan:</strong> Klik untuk masuk ke Dashboard SIPADI dengan hak akses dan folder dokumen sesuai peran yang dipilih.</div>
            </div>
        </div>
    </div>

    <!-- 4.2 MODAL NAVBAR -->
    <h3 class="section-heading">4.2 Modal "Ganti Jabatan" pada Header Navbar Cepat tanpa Logout</h3>
    <p>Saat sedang bekerja, pegawai dapat berganti peran secara fleksibel kapan saja tanpa perlu keluar (*logout*) dari aplikasi:</p>

    <!-- MOCKUP SCREENSHOT 07 -->
    <div class="mockup-card">
        <div class="mockup-header">
            <div class="mockup-header-title">
                <strong>Tangkapan Layar 4.2:</strong> Modal Navbar "Ganti Jabatan" saat Bekerja di SIPADI
            </div>
            <span class="mockup-header-badge">Navbar Switcher</span>
        </div>
        <div class="mockup-body">
            <div class="mockup-img-wrapper">
                <img src="data:image/png;base64,${img07Base64}" alt="Modal Ganti Jabatan Navbar">
                
                <!-- Pin 1: Nama & Jabatan di Header Navbar -->
                <div class="action-pin" style="top: 6%; left: 88%;">1</div>

                <!-- Pin 2: Modal Pilihan Role Radio Button -->
                <div class="action-pin" style="top: 48%; left: 50%;">2</div>

                <!-- Pin 3: Tombol Simpan Perubahan -->
                <div class="action-pin" style="top: 68%; left: 63%;">3</div>
            </div>
        </div>
        <div class="pin-legend-grid">
            <div class="pin-legend-header">Panduan Ganti Jabatan pada Navbar:</div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">1</span>
                <div class="pin-legend-text"><strong>Indikator Header:</strong> Klik nama atau jabatan aktif pada pojok kanan atas navbar untuk memunculkan modal.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">2</span>
                <div class="pin-legend-text"><strong>Pilihan Radio Button:</strong> Pilih peran yang ingin diaktifkan, misalnya beralih ke <code>Plh. VP Asset &amp; Information Technology</code>.</div>
            </div>
            <div class="pin-legend-item">
                <span class="pin-legend-num">3</span>
                <div class="pin-legend-text"><strong>Simpan Perubahan:</strong> Klik tombol biru untuk langsung mengalihkan sesi aktif persuratan seketika itu juga.</div>
            </div>
        </div>
    </div>
</div>

<!-- ================= BAB 4 (LANJUTAN NOTIFIKASI & DIAGRAM) ================= -->
<div class="page-break">
    <h3 class="section-heading">4.3 Notifikasi Sukses Instan &amp; Legalitas TTE Naskah Sah Plh</h3>
    <p>Sistem SIPADI versi terbaru telah disempurnakan dengan pesan notifikasi yang secara eksplisit mencantumkan nama jabatan target:</p>

    <div class="card-alert-success" style="font-size: 9.5pt;">
        <strong>Sukses:</strong> Assignment aktif berhasil diganti ke <strong>Plh. VP Asset &amp; Information Technology</strong>.
    </div>

    <p><strong>Dampak Yuridis &amp; Operasional Persuratan:</strong></p>
    <ul>
        <li><strong>Kotak Masuk &amp; Disposisi Eksekutif:</strong> Seluruh naskah masuk dan disposisi yang dialamatkan kepada VP Asset &amp; IT langsung mengalir ke meja digital TES BOD 1.</li>
        <li><strong>Tanda Tangan Elektronik (TTE):</strong> Saat menyetujui draf naskah divisi, tanda tangan terbit secara sah dengan titel <code>Plh. VP Asset &amp; Information Technology</code> (tanpa tulisan "Definitif" yang keliru).</li>
        <li><strong>QR Code Validasi:</strong> Lembar sertifikasi verifikasi naskah mencantumkan identitas resmi penandatangan berdasarkan Surat Perintah Plh yang sah di database.</li>
    </ul>

    <!-- 4.4 DIAGRAM 4.1 -->
    <h3 class="section-heading">4.4 Diagram Interaksi Pengguna &amp; Tanda Tangan Elektronik</h3>
    <div class="diagram-box">
        ${svg3}
        <div class="diagram-caption">DIAGRAM 4.1: ALUR INTERAKSI PENGGUNA SAAT LOGIN, SWITCH ROLE, DAN PENANDATANGANAN RESMI</div>
    </div>
</div>

<!-- ================= BAB 5 ================= -->
<div class="page-break">
    <h2 class="bab-heading">BAB 5: SOP &amp; PANDUAN PENCEGAHAN MASALAH SUPERADMIN</h2>

    <h3 class="section-heading">5.1 Prosedur Pengakhiran Masa Plh saat Pejabat Definitif Kembali Aktif</h3>
    <p>Ketika pejabat definitif (Isma Rezza Indrata, S.E.) telah selesai masa cuti atau dinas luar dan kembali bertugas aktif di kantor:</p>
    <div class="card-enterprise">
        <div class="step-row">
            <div class="step-badge">1</div>
            <div class="step-body">
                <div class="step-title">Tutup Penugasan Plh TES BOD 1</div>
                <div class="step-desc">Buka menu <strong>Assignment Jabatan</strong>, temukan baris Plh TES BOD 1, klik <strong>Edit</strong>, dan ubah status menjadi <code>Tidak Aktif</code>. Pengakhiran ini tidak mengganggu status AVP IT definitifnya.</div>
            </div>
        </div>
        <div class="step-row">
            <div class="step-badge success">2</div>
            <div class="step-body">
                <div class="step-title">Otomatisasi Kembali ke Single Role</div>
                <div class="step-desc">Saat login berikutnya, TES BOD 1 tidak lagi disodorkan modal pemilihan peran karena hanya memiliki 1 penugasan aktif (AVP IT).</div>
            </div>
        </div>
    </div>

    <h3 class="section-heading">5.2 Otomasi Reassignment Engine: Bebas Deadlock Naskah Menunggu TTE</h3>
    <div class="card-alert-info">
        <strong>FITUR KEAMANAN SISTEM BARU (PATCH 23 NOVEMBER 2026):</strong><br>
        Sebelumnya, jika ada naskah Surat Keluar atau Surat Tugas yang sedang menunggu TTE pejabat Plh lalu penugasan Plh tersebut berakhir, naskah dapat mengalami <em>deadlock</em> karena penandatangan lama sudah nonaktif. Pada pembaruan terkini, SIPADI telah dilengkapi <strong>Reassignment Work Adapters</strong>:
        <ul style="padding-left: 18px; margin-top: 6px; margin-bottom: 0;">
            <li><code>SuratKeluarPenandatanganWorkAdapter</code>: Otomatis mengalihkan naskah gantung ke pejabat aktif yang sah.</li>
            <li><code>SuratTugasPenandatanganWorkAdapter</code>: Mengalihkan wewenang penandatanganan surat tugas secara aman.</li>
            <li><code>DocumentInboxWorkAdapter</code>: Menyelaraskan baris disposisi masuk agar tidak hilang dari tabel staf penerima.</li>
        </ul>
    </div>

    <div style="margin-top: 24px; padding: 12px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; text-align: center; font-size: 8pt; color: #64748b;">
        <strong>DOKUMEN PANDUAN RESMI PT SANG HYANG SERI • SISTEM INFORMASI PERSURATAN DIGITAL (SIPADI)</strong><br>
        Disusun &amp; Diverifikasi oleh Corporate Secretary &amp; Tim IT SIPADI Enterprise 2026.
    </div>
</div>

</body>
</html>
`;

console.log('--- 5. MENYIMPAN FILE HTML PRINTABLE ---');
fs.writeFileSync(htmlPath, fullHtml, 'utf8');

// Also create Markdown documentation
const mdContent = `# BUKU MANUAL OPERASIONAL: TATA KELOLA & PEMBUATAN ASSIGNMENT JABATAN SIPADI ENTERPRISE
**PT Sang Hyang Seri • Danantara Indonesia**  
*Dokumen Rilis: 24 November 2026*  
*Target: Superadmin, Corporate Secretary & Tim IT*  
*Versi Sistem: SIPADI v1.1 Enterprise*

---

## DAFTAR ISI
1. [BAB 1: Fondasi Arsitektur & Prinsip Multi-Assignment SIPADI](#bab-1-fondasi-arsitektur--prinsip-multi-assignment-sipadi)
2. [BAB 2: Skenario 1 — Penetapan Jabatan Definitif (AVP IT)](#bab-2-skenario-1--penetapan-jabatan-definitif-avp-it)
   - 2.1 Prasyarat: Pengakhiran Pejabat Lama (Alvia Nur Prasetyo, ID #44)
   - 2.2 Jalur 1: Penambahan via Menu Detail Master Karyawan (Terkunci Otomatis)
   - 2.3 Jalur 2: Penambahan Langsung via Menu Master Assignment Jabatan
   - 2.4 Matriks Perbandingan Efisiensi Jalur 1 vs Jalur 2
   - 2.5 Diagram Flowchart 2.1
3. [BAB 3: Skenario 2 — Penambahan Multi-Assignment (Plh. VP Asset & IT)](#bab-3-skenario-2--penambahan-multi-assignment-plh-vp-asset--it)
4. [BAB 4: Verifikasi Sisi Pengguna (Role Switcher & TTE Resmi)](#bab-4-verifikasi-sisi-pengguna-role-switcher--tte-resmi)
5. [BAB 5: SOP & Panduan Pencegahan Masalah Superadmin](#bab-5-sop--panduan-pencegahan-masalah-superadmin)

---

## BAB 1: Fondasi Arsitektur & Prinsip Multi-Assignment SIPADI
* **SSOT Architecture:** Pengelolaan penugasan terpusat pada tabel \`tb_jabatan_assignment\`. Kolom pada \`tb_karyawan\` diselaraskan otomatis.
* **Aturan Definitif:** Maksimal 1 orang per kursi jabatan. Kursi tidak boleh diduduki dua pejabat definitif sekaligus.
* **Wewenang Rangkap (Plh/Plt):** Diizinkan berdampingan dengan pejabat definitif tanpa mematikan jabatan pokoknya.
* **Dua Jalur Penambahan:**
  - **Jalur 1 (Detail Karyawan):** Nama pegawai terkunci otomatis (\`return_context=show_karyawan\`). Sangat aman dari salah pilih.
  - **Jalur 2 (Master Assignment):** Pilihan pegawai fleksibel via dropdown untuk penugasan massal / lintas pegawai.

---

## BAB 2: Skenario 1 — Penetapan Jabatan Definitif (AVP IT)
Mengangkat **TES BOD 1 (ID: 910)** menjadi **AVP Information Technology** (ID Jabatan: 86):
* **Prasyarat (Pengakhiran Pejabat Lama):** Buka penugasan Alvia Nur Prasetyo, S.T. (Assignment ID: 44). Ubah status menjadi \`Tidak Aktif\` dengan tanggal selesai TMT.
* **Jalur 1 (Detail Karyawan):**
  1. Buka Master Karyawan, cari \`tes\`, klik tombol detail mata biru.
  2. Pada panel *Riwayat Assignment Jabatan*, klik \`+ Tambah Assignment\`.
  3. Form terbuka dengan nama TES BOD 1 terkunci otomatis. Pilih jabatan AVP IT, jenis Definitif, simpan penugasan.
* **Jalur 2 (Master Assignment):**
  1. Buka Master Assignment Jabatan, klik \`+ Tambah Assignment\`.
  2. Pilih TES BOD 1 dari dropdown, pilih jabatan AVP IT, jenis Definitif, simpan penugasan.
* **Diagram 2.1:** Tersedia flowchart lengkap langkah-demi-langkah dengan badge berjarak lega.

---

## BAB 3: Skenario 2 — Penambahan Multi-Assignment (Plh. VP Asset & IT)
Menambahkan wewenang rangkap **Plh. VP Asset & Information Technology**:
* **Aturan Khusus Plh:** Pejabat definitif (Isma Rezza Indrata, S.E.) **TIDAK DINONAKTIFKAN**. Cukup pastikan penugasan Plh lama (jika ada) telah ditutup.
* **Input Penugasan:** Pilih jabatan VP Asset & IT, jenis \`Plh.\`, status \`Aktif\`, dan tentukan rentang TMT Mulai s.d. Selesai.
* **Hasil:** Pegawai TES BOD 1 sah memegang 2 penugasan aktif (AVP IT Definitif + Plh. VP Asset & IT).
* **Diagram 3.1:** Tersedia flowchart multi-assignment tanpa merusak jabatan pokok.

---

## BAB 4: Verifikasi Sisi Pengguna
* **Login Multi-Role:** Sistem mendeteksi 2 penugasan aktif dan menyediakan layar transisi *Pilih Assignment*.
* **Modal Navbar:** Pegawai dapat beralih peran kapan saja tanpa logout melalui tombol *Ganti Jabatan* di navbar.
* **Notifikasi Sukses:** *"Sukses: Assignment aktif berhasil diganti ke Plh. VP Asset & Information Technology."*
* **TTE Legal:** Naskah dinas terbit sah membubuhkan titel \`Plh. VP Asset & Information Technology\` lengkap dengan QR Code validasi.
* **Diagram 4.1:** Alur interaksi pengguna saat login, switch role, dan eksekusi TTE.

---

## BAB 5: SOP & Best Practice
* Pengakhiran masa Plh saat pejabat definitif kembali bertugas.
* Proteksi Reassignment Work Adapters anti-deadlock naskah gantung.
`;
fs.writeFileSync(mdPath, mdContent, 'utf8');

console.log('--- 6. MERENDER PDF RESMI VIA MICROSOFT EDGE HEADLESS ---');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfPath}" --print-to-pdf-no-header file:///${htmlPath.replace(/\\/g, '/')}`;

try {
    execSync(edgeCmd, { stdio: 'inherit' });
    const stats = fs.statSync(pdfPath);
    console.log(`SUKSES! PDF Manual Book Berhasil Dibuat: ${pdfPath} (${(stats.size / 1024).toFixed(1)} KB)`);
} catch(err) {
    console.error('Gagal generate PDF via Edge:', err);
}

// Generate Word .doc
console.log('--- 7. MENYIMPAN FORMAT DOKUMEN WORD (.DOC) ---');
fs.writeFileSync(docPath, fullHtml, 'utf8');
const docStats = fs.statSync(docPath);
console.log(`SUKSES! Word Doc Berhasil Dibuat: ${docPath} (${(docStats.size / 1024).toFixed(1)} KB)`);

console.log('--- SELESAI! SEMUA DOKUMEN MANUAL BOOK SIAP! ---');
