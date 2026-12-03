const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/laporan-audit-bug-sipadi';
const assetsDir = path.join(baseDir, 'assets');
const htmlPath = path.join(baseDir, 'printable_audit_report.html');
const pdfPath = path.join(baseDir, 'LAPORAN_AUDIT_SISTEM_SIPADI.pdf');
const docPath = path.join(baseDir, 'LAPORAN_AUDIT_SISTEM_SIPADI.doc');

console.log('--- 1. LOADING CORPORATE ASSETS & LOGOS ---');
const logoDanantaraBase64 = fs.readFileSync(path.join(assetsDir, 'logo_danantara_indonesia.png')).toString('base64');
const logoSHSBase64 = fs.readFileSync(path.join(assetsDir, 'logo_sang_hyang_seri_persero.png')).toString('base64');

console.log('--- 2. CONSTRUCTING SANG HYANG SERI THEMED AUDIT REPORT HTML ---');

const htmlContent = `<!DOCTYPE html>
<html lang="id" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <title>Laporan Audit Kesehatan Sistem, Integritas Data, & Deteksi Bug SIPADI - PT Sang Hyang Seri</title>
    <!--[if gte mso 9]>
    <xml>
        <w:WordDocument>
            <w:View>Print</w:View>
            <w:Zoom>100</w:Zoom>
            <w:DoNotOptimizeForBrowser/>
        </w:WordDocument>
    </xml>
    <![endif]-->
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 14mm 14mm 14mm;
            @bottom-right {
                content: counter(page);
            }
        }

        *, *:before, *:after {
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.45;
            color: #1e293b;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
        }

        .page-break {
            page-break-before: always;
            break-before: page;
        }

        .avoid-break {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* ==================== SANG HYANG SERI COVER PAGE ==================== */
        .cover-page {
            width: 100%;
            height: 268mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08);
            page-break-after: always;
            break-after: page;
            position: relative;
        }

        /* TOP SECTION: RICH EMERALD GREEN GRADIENT (SHS AGRO THEME) */
        .cover-top-emerald {
            height: 60%;
            background: linear-gradient(135deg, #022c22 0%, #064e3b 45%, #047857 85%, #059669 100%);
            position: relative;
            padding: 30px 38px 24px 38px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #ffffff;
            overflow: hidden;
        }

        /* Abstract Decorative Circles */
        .bg-circle-1 {
            position: absolute;
            top: -100px;
            right: -60px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.22) 0%, rgba(6, 78, 59, 0) 70%);
            pointer-events: none;
        }

        .bg-circle-2 {
            position: absolute;
            bottom: -80px;
            left: 40px;
            width: 320px;
            height: 320px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(245, 158, 11, 0.18) 0%, rgba(4, 120, 87, 0) 70%);
            pointer-events: none;
        }

        /* TOP HEADER: WHITE LOGO CAPSULE & BADGE */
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
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
            gap: 16px;
        }

        .logo-capsule img.logo-danantara {
            height: 28px;
            width: auto;
            display: block;
        }

        .logo-capsule .divider {
            width: 1.5px;
            height: 24px;
            background: #cbd5e1;
        }

        .logo-capsule img.logo-shs {
            height: 32px;
            width: auto;
            display: block;
        }

        .cover-edition-tag {
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #d1fae5;
            background: rgba(255, 255, 255, 0.12);
            padding: 5px 12px;
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(4px);
            z-index: 2;
        }

        /* HERO TITLE SECTION */
        .cover-hero {
            z-index: 2;
            margin: 10px 0;
        }

        .cover-super-badge {
            font-size: 8.5pt;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #fef08a; /* Golden accent */
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .cover-title-sipadi {
            font-size: 52pt;
            font-weight: 900;
            line-height: 1;
            letter-spacing: -1.5px;
            color: #ffffff;
            margin: 0 0 6px 0;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        .dot-padi {
            color: #f59e0b; /* Golden Rice Wheat */
        }

        .cover-doc-title {
            font-size: 15pt;
            font-weight: 800;
            color: #f8fafc;
            line-height: 1.3;
            margin: 0 0 6px 0;
            letter-spacing: 0.2px;
        }

        .cover-doc-sub {
            font-size: 10pt;
            color: #a7f3d0;
            font-weight: 500;
            line-height: 1.4;
            max-width: 620px;
            margin: 0;
        }

        /* SCORE & STATUS CHIPS ON COVER */
        .cover-score-row {
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 2;
            background: rgba(0, 0, 0, 0.25);
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .score-pill {
            display: inline-flex;
            align-items: baseline;
            gap: 4px;
            background: #ffffff;
            padding: 4px 10px;
            border-radius: 6px;
            color: #064e3b;
        }

        .score-pill .num {
            font-size: 16pt;
            font-weight: 900;
            color: #047857;
            line-height: 1;
        }

        .score-pill .denom {
            font-size: 8pt;
            font-weight: 700;
            color: #64748b;
        }

        .score-status-text {
            font-size: 8.5pt;
            font-weight: 700;
            color: #fef08a;
            letter-spacing: 0.5px;
        }

        .security-badge {
            margin-left: auto;
            font-size: 7.5pt;
            font-weight: 700;
            color: #ffffff;
            background: rgba(16, 185, 129, 0.25);
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid #10b981;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* VIBRANT DUAL STRIPE SEPARATOR */
        .cover-stripe {
            height: 5px;
            width: 100%;
            background: linear-gradient(90deg, #f59e0b 0%, #10b981 50%, #f59e0b 100%);
            flex-shrink: 0;
            z-index: 3;
        }

        /* BOTTOM SECTION: EXECUTIVE WHITE/SLATE */
        .cover-bottom-white {
            height: 40%;
            background: #ffffff;
            padding: 24px 38px 20px 38px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .bottom-title-wrap {
            margin-bottom: 12px;
        }

        .bottom-title {
            font-size: 8.5pt;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #047857;
            display: inline-block;
            border-bottom: 2px solid #059669;
            padding-bottom: 3px;
        }

        .bottom-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: auto;
        }

        .bottom-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-top: 2.5px solid #047857;
            border-radius: 6px;
            padding: 8px 10px;
        }

        .bottom-card-num {
            font-size: 7.5pt;
            font-weight: 800;
            color: #059669;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .bottom-card-title {
            font-size: 9.5pt;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
            line-height: 1.25;
        }

        .bottom-card-desc {
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.4;
        }

        .cover-footer-meta {
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8pt;
            color: #64748b;
        }

        .footer-entity {
            font-weight: 800;
            color: #064e3b;
            letter-spacing: 0.3px;
        }

        /* ==================== INTERNAL PAGE HEADERS & CONTENT ==================== */
        .corporate-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2.5px solid #047857;
            padding-bottom: 6px;
            margin-bottom: 14px;
        }

        .corporate-header img.logo-left {
            height: 32px;
            object-fit: contain;
        }

        .corporate-header img.logo-right {
            height: 32px;
            object-fit: contain;
        }

        .header-title-box {
            text-align: center;
        }

        .header-title-box .org-name {
            font-size: 7.5pt;
            font-weight: 800;
            color: #064e3b;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .header-title-box .doc-type {
            font-size: 9.5pt;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.5px;
        }

        /* HEADINGS & TYPOGRAPHY */
        h1, h2, h3, h4 {
            color: #0f172a;
            font-weight: 700;
            margin-top: 11pt;
            margin-bottom: 5pt;
        }

        h2 {
            font-size: 11.5pt;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 3px;
            color: #065f46;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        h3 {
            font-size: 9.5pt;
            color: #1e293b;
            margin-top: 9pt;
            border-left: 3.5px solid #047857;
            padding-left: 7px;
        }

        h4 {
            font-size: 8.5pt;
            color: #334155;
            margin-top: 7pt;
        }

        p {
            margin: 0 0 5pt 0;
            text-align: justify;
        }

        ul, ol {
            margin: 0 0 6pt 0;
            padding-left: 18px;
        }

        li {
            margin-bottom: 2.5pt;
        }

        /* TABLES */
        table.audit-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 11px 0;
            font-size: 8pt;
        }

        table.audit-table th {
            background-color: #064e3b; /* Sang Hyang Seri Deep Green */
            color: #ffffff;
            font-weight: 700;
            text-align: left;
            padding: 5px 7px;
            border: 1px solid #047857;
            font-size: 7.5pt;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        table.audit-table td {
            padding: 5px 7px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }

        table.audit-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        /* BADGES */
        .badge {
            display: inline-block;
            font-size: 7pt;
            font-weight: 700;
            padding: 2px 5px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-critical {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        .badge-high {
            background-color: #ffedd5;
            color: #c2410c;
            border: 1px solid #fdba74;
        }

        .badge-medium {
            background-color: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .badge-low {
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }

        .badge-ok {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        /* CALLOUTS */
        .callout {
            border-radius: 5px;
            padding: 7px 10px;
            margin: 6px 0;
            font-size: 8pt;
        }

        .callout-info {
            background-color: #ecfdf5;
            border-left: 3.5px solid #059669;
            color: #065f46;
        }

        .callout-danger {
            background-color: #fef2f2;
            border-left: 3.5px solid #ef4444;
            color: #991b1b;
        }

        /* CODE BOXES */
        pre.code-box {
            background-color: #0f172a;
            color: #f8fafc;
            padding: 7px 10px;
            border-radius: 5px;
            font-family: Consolas, "Courier New", monospace;
            font-size: 7.5pt;
            overflow-x: auto;
            margin: 5px 0 8px 0;
            line-height: 1.35;
            border: 1px solid #334155;
        }

        code.inline-code {
            font-family: Consolas, "Courier New", monospace;
            font-size: 8pt;
            background-color: #f1f5f9;
            color: #b91c1c;
            padding: 1px 3px;
            border-radius: 3px;
            border: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>

<!-- ==================== SANG HYANG SERI COVER PAGE ==================== -->
<div class="cover-page">
    <div class="cover-top-emerald">
        <div class="bg-circle-1"></div>
        <div class="bg-circle-2"></div>

        <div class="cover-header-row">
            <div class="logo-capsule">
                <img class="logo-danantara" src="data:image/png;base64,${logoDanantaraBase64}" alt="Danantara Indonesia" />
                <div class="divider"></div>
                <img class="logo-shs" src="data:image/png;base64,${logoSHSBase64}" alt="PT Sang Hyang Seri" />
            </div>
            <div class="cover-edition-tag">SIKLUS I &bull; AUDIT AWAL (BASELINE) &bull; NOV 2026</div>
        </div>

        <div class="cover-hero">
            <div class="cover-super-badge">&#9670; SIKLUS I: AUDIT AWAL & BASELINE ASSESSMENT (7 PILAR)</div>
            <h1 class="cover-title-sipadi">SIPADI<span class="dot-padi">.</span></h1>
            <div class="cover-doc-title">LAPORAN AUDIT SISTEM, INTEGRITAS DATA, & DETEKSI BUG</div>
            <p class="cover-doc-sub">Pemeriksaan Menyeluruh Berdasarkan 7 Pilar Arsitektur, Log Transaksi, dan Kinerja Lingkungan Kontainer Docker Produksi</p>
        </div>

        <div class="cover-score-row">
            <div class="score-pill">
                <span class="num">84</span>
                <span class="denom">/100</span>
            </div>
            <div class="score-status-text">INDEKS KESEHATAN SISTEM (BASELINE): OPERASIONAL DENGAN TINDAKAN PERBAIKAN</div>
            <div class="security-badge">ZERO DATABASE WRITES &bull; READ-ONLY</div>
        </div>
    </div>

    <!-- VIBRANT STRIPE SEPARATOR -->
    <div class="cover-stripe"></div>

    <!-- BOTTOM EXECUTIVE SECTION -->
    <div class="cover-bottom-white">
        <div class="bottom-title-wrap">
            <span class="bottom-title">RUANG LINGKUP 7 PILAR PEMERIKSAAN SISTEM</span>
        </div>

        <div class="bottom-grid">
            <div class="bottom-card">
                <div class="bottom-card-num">PILAR 1</div>
                <div class="bottom-card-title">Alur & Transaksi</div>
                <div class="bottom-card-desc">Audit status 3.285 SK & 6.922 Memo, pencegahan nomor ganda & naskah macet.</div>
            </div>
            <div class="bottom-card">
                <div class="bottom-card-num">PILAR 2 & 6</div>
                <div class="bottom-card-title">Runtime & Docker</div>
                <div class="bottom-card-desc">Analisis 195.713 baris log, perbaikan ekstensi PHP intl, LibreOffice engine.</div>
            </div>
            <div class="bottom-card">
                <div class="bottom-card-num">PILAR 4 & 7</div>
                <div class="bottom-card-title">Integritas Data</div>
                <div class="bottom-card-desc">Adapter 2.803 naskah era legacy vs SSOT dan konsistensi multi-assignment.</div>
            </div>
            <div class="bottom-card">
                <div class="bottom-card-num">PILAR 5</div>
                <div class="bottom-card-title">Keamanan & IDOR</div>
                <div class="bottom-card-desc">Verifikasi isolasi file lampiran fisik, authorization middleware & policy.</div>
            </div>
        </div>

        <div class="cover-footer-meta">
            <div class="footer-entity">PT SANG HYANG SERI (PERSERO) &bull; DANANTARA INDONESIA</div>
            <div>Dokumen Baseline Permanen (Siklus I) &bull; Re-Audit Wajib Folder Terpisah</div>
        </div>
    </div>
</div>

<!-- ==================== PAGE 2: RINGKASAN & MATRIKS ==================== -->
<div class="corporate-header">
    <img src="data:image/png;base64,${logoDanantaraBase64}" class="logo-left" alt="Danantara">
    <div class="header-title-box">
        <div class="org-name">PT Sang Hyang Seri &bull; Danantara Indonesia</div>
        <div class="doc-type">LAPORAN AUDIT SISTEM SIPADI (SIKLUS I — BASELINE)</div>
    </div>
    <img src="data:image/png;base64,${logoSHSBase64}" class="logo-right" alt="SHS">
</div>

<h2>1. RINGKASAN EKSEKUTIF (EXECUTIVE SUMMARY)</h2>
<div class="callout callout-info" style="margin-bottom: 8px;">
    <strong>KETENTUAN PENGARSIPAN MULTI-SIKLUS (IMMUTABLE BASELINE):</strong>
    Laporan ini merupakan hasil audit <strong>Siklus I (Baseline Assessment)</strong> yang bersifat permanen dan tidak boleh ditimpa/diubah. Setiap pengujian ulang berikutnya (Siklus II dst.) wajib dibuatkan direktori baru secara terpisah (misal: <code>docs/laporan-audit-bug-sipadi-siklus-2/</code>) guna menjaga rekam jejak historis perbaikan mutu sistem.
</div>
<p>
Audit kesehatan sistem dan deteksi <em>bug</em> ini dilaksanakan secara menyeluruh terhadap seluruh lapisan aplikasi <strong>SIPADI (Sistem Informasi Persuratan dan Kearsipan Digital)</strong>. Pemeriksaan difokuskan pada keandalan logika alur naskah, kestabilan kode backend Laravel, integritas data historis, keamanan akses, serta performa mesin rendering dokumen PDF berbasis kontainer Docker. Seluruh pengujian dijalankan dengan kepatuhan mutlak pada asas <strong>ZERO DATABASE WRITES</strong> untuk melindungi keaslian data operasional persuratan PT Sang Hyang Seri.
</p>

<h3>1.1 Ringkasan Evaluasi 7 Pilar Utama</h3>
<table class="audit-table">
    <thead>
        <tr>
            <th style="width: 28%;">Pilar Pengujian</th>
            <th style="width: 14%;">Skor Pilar</th>
            <th style="width: 18%;">Status</th>
            <th>Catatan Utama Auditor</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Pilar 1: Alur Bisnis & Transaksi</strong></td>
            <td><strong>78 / 100</strong></td>
            <td><span class="badge badge-high">Perlu Tindakan</span></td>
            <td>Ditemukan 1 nomor memo ganda (<em>race condition</em>) dan 86 naskah tertahan di Kotak Proses.</td>
        </tr>
        <tr>
            <td><strong>Pilar 2: Log Backend & Runtime</strong></td>
            <td><strong>75 / 100</strong></td>
            <td><span class="badge badge-critical">Perlu Tindakan</span></td>
            <td>Modul PHP <code>intl</code> belum terpasang memicu HTTP 500; relasi <code>assignments()</code> belum dialiaskan.</td>
        </tr>
        <tr>
            <td><strong>Pilar 3: Antarmuka UI/UX & JS</strong></td>
            <td><strong>88 / 100</strong></td>
            <td><span class="badge badge-ok">Stabil</span></td>
            <td>Vite manifest sehat; template Blade responsif; terdeteksi riwayat view Surat Tugas hilang.</td>
        </tr>
        <tr>
            <td><strong>Pilar 4: Integritas Data & Dual-Engine</strong></td>
            <td><strong>80 / 100</strong></td>
            <td><span class="badge badge-medium">Perhatian</span></td>
            <td>Dual-Engine Read Adapter terbukti krusial untuk 2.803 SK & 6.189 Memo era <em>legacy</em>.</td>
        </tr>
        <tr>
            <td><strong>Pilar 5: Keamanan & Kontrol Akses</strong></td>
            <td><strong>95 / 100</strong></td>
            <td><span class="badge badge-ok">Sangat Baik</span></td>
            <td>Proteksi otorisasi controller kuat; isolasi file lampiran terproteksi dari kebocoran IDOR.</td>
        </tr>
        <tr>
            <td><strong>Pilar 6: Mesin Konversi Docker</strong></td>
            <td><strong>92 / 100</strong></td>
            <td><span class="badge badge-ok">Sangat Baik</span></td>
            <td>PHP 8.3.31 aman dari CVE-2024-4577; LibreOffice 25.2.3 aktif; partisi /tmp sehat (2%).</td>
        </tr>
        <tr>
            <td><strong>Pilar 7: Sesi Multi-Assignment</strong></td>
            <td><strong>82 / 100</strong></td>
            <td><span class="badge badge-medium">Perhatian</span></td>
            <td>Terdeteksi penugasan ganda aktif definitif pada Jabatan ID 1 (Superadmin) dan Jabatan ID 1013.</td>
        </tr>
    </tbody>
</table>

<h2>2. MATRIKS TEMUAN AUDIT (SEVERITY MATRIX)</h2>
<p>
Tabel berikut merangkum seluruh anomali teknis dan potensi kegagalan yang ditemukan, diurutkan berdasarkan tingkat keparahan dampak terhadap operasional perusahaan:
</p>

<table class="audit-table">
    <thead>
        <tr>
            <th style="width: 8%;">ID</th>
            <th style="width: 13%;">Pilar</th>
            <th style="width: 25%;">Komponen Terdampak</th>
            <th style="width: 13%;">Keparahan</th>
            <th>Deskripsi Masalah & Dampak Operasional</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>BUG-01</strong></td>
            <td>Pilar 2 & 6</td>
            <td><code>sipadi-php</code> / Blade Views</td>
            <td><span class="badge badge-critical">CRITICAL</span></td>
            <td><strong>Modul PHP <code>intl</code> tidak terpasang di kontainer.</strong> Pemanggilan <code>Illuminate\\Support\\Number::fileSize()</code> pada rincian dokumen lampiran memicu Fatal Crash HTTP 500 bagi pengguna.</td>
        </tr>
        <tr>
            <td><strong>BUG-02</strong></td>
            <td>Pilar 1</td>
            <td><code>tb_memo</code> / Numbering Service</td>
            <td><span class="badge badge-critical">CRITICAL</span></td>
            <td><strong>Duplikasi nomor memorandum sah akibat <em>race condition</em>.</strong> Nomor <code>3/MM/KEU.../27/VII/2026</code> terbit ganda pada ID Memo 1931 & 1941 yang selesai dalam selisih 5 detik tanpa <em>pessimistic lock</em>.</td>
        </tr>
        <tr>
            <td><strong>BUG-03</strong></td>
            <td>Pilar 2</td>
            <td><code>App\\Models\\Karyawan</code></td>
            <td><span class="badge badge-high">HIGH</span></td>
            <td><strong>Ketiadaan method alias <code>assignments()</code>.</strong> Pemanggilan eager-loading <code>$user->load('assignments')</code> memicu <code>RelationNotFoundException</code> karena relasi resmi bernama <code>jabatanAssignments()</code>.</td>
        </tr>
        <tr>
            <td><strong>BUG-04</strong></td>
            <td>Pilar 2</td>
            <td><code>tb_tembusan_disposisi_suratmasuk</code></td>
            <td><span class="badge badge-high">HIGH</span></td>
            <td><strong>Mismatch kolom kueri SQL (244 kali di log).</strong> Kueri membaca <code>assignment_id</code> pada tabel tembusan disposisi yang skema aslinya menggunakan kolom <code>id_karyawan</code>.</td>
        </tr>
        <tr>
            <td><strong>BUG-05</strong></td>
            <td>Pilar 1</td>
            <td>Kotak Proses Persuratan</td>
            <td><span class="badge badge-high">HIGH</span></td>
            <td><strong>86 naskah dinas macet (*stuck*) berkepanjangan (>40 hari).</strong> 44 Surat Keluar dan 42 Memo tertahan di meja pemeriksa / penandatangan tanpa adanya modul pengingat otomatis (SLA reminder).</td>
        </tr>
        <tr>
            <td><strong>BUG-06</strong></td>
            <td>Pilar 7</td>
            <td><code>tb_jabatan_assignment</code></td>
            <td><span class="badge badge-medium">MEDIUM</span></td>
            <td><strong>Penugasan aktif ganda definitif pada jabatan tunggal.</strong> Jabatan ID 1 (Superadmin) dan Jabatan ID 1013 memiliki 2 pemegang penugasan definitif aktif dengan <code>is_primary = 1</code> bersamaan.</td>
        </tr>
        <tr>
            <td><strong>BUG-07</strong></td>
            <td>Pilar 4</td>
            <td>Dual-Engine Read Adapter</td>
            <td><span class="badge badge-medium">MEDIUM</span></td>
            <td><strong>2.803 Surat Keluar & 6.189 Memo era lama belum tercatat di <code>tb_document_actors</code>.</strong> Ketergantungan absolut pada adapter fallback legacy agar data penandatangan lama tidak bernilai null.</td>
        </tr>
        <tr>
            <td><strong>BUG-08</strong></td>
            <td>Pilar 2</td>
            <td>WebSocket / Reverb Config</td>
            <td><span class="badge badge-low">LOW</span></td>
            <td><strong>Host WebSocket <code>reverb</code> tidak dapat di-resolve oleh cURL kontainer.</strong> Menghasilkan 10 log warning pada ekosistem lokal sebelum dialihkan ke driver log.</td>
        </tr>
    </tbody>
</table>

<!-- ==================== PAGE 3: PILAR 1 & PILAR 2 ==================== -->
<div class="page-break"></div>

<div class="corporate-header">
    <img src="data:image/png;base64,${logoDanantaraBase64}" class="logo-left" alt="Danantara">
    <div class="header-title-box">
        <div class="org-name">PT Sang Hyang Seri &bull; Danantara Indonesia</div>
        <div class="doc-type">LAPORAN AUDIT SISTEM SIPADI (SIKLUS I — BASELINE)</div>
    </div>
    <img src="data:image/png;base64,${logoSHSBase64}" class="logo-right" alt="SHS">
</div>

<h2>3. INVESTIGASI & ANALISIS MENDALAM (PILAR 1 & PILAR 2)</h2>

<h3>PILAR 1: ALUR BISNIS & TRANSAKSI DOKUMEN (WORKFLOW)</h3>

<div class="callout callout-danger">
    <strong>TEMUAN KRITIS (BUG-02): Duplikasi Nomor Memorandum Sah Akibat Race Condition</strong>
    <p style="margin-top:3px;">
    Kueri audit menemukan duplikasi nomor surat resmi pada tabel <code>tb_memo</code> berstatus <code>selesai</code>:
    <br>&bull; <strong>Nomor Memo</strong>: <code>3/MM/KEU.80.1/SHS.03.03.01/27/VII/2026</code>
    <br>&bull; <strong>Record 1 (ID 1931)</strong>: <em>"Konfirmasi UMKK sdr Hata Huda Setiawan"</em> &bull; Pembuat: ID 668 &bull; Penandatangan: ID 667 &bull; Selesai: <code>2026-07-27 13:24:55</code>
    <br>&bull; <strong>Record 2 (ID 1941)</strong>: <em>"Konfirmasi UMKK sdr Wildan Hidayat"</em> &bull; Pembuat: ID 668 &bull; Penandatangan: ID 667 &bull; Selesai: <code>2026-07-27 13:25:00</code> (Selisih 5 detik)
    </p>
</div>

<p>
<strong>Analisis Akar Masalah (Root Cause)</strong>: Pada service penerbitan nomor, penentuan nomor urut menggunakan kueri <code>MAX(nomor_urut)</code> tanpa disertai transaksi terkunci (<em>pessimistic locking</em> / <code>lockForUpdate()</code>). Karena dua dokumen ditandatangani hampir serentak (jeda 5 detik), transaksi kedua mengeksekusi kueri sebelum transaksi pertama menyelesaikan penulisan record barunya ke database. Hal ini menimbulkan inkonsistensi legalitas naskah dinas.
</p>

<p>
<strong>Distribusi Status Dokumen & Naskah Macet (Stuck Documents)</strong>:
</p>
<ul>
    <li><strong>Surat Keluar (Total 3.285)</strong>: Terdapat <strong>38 naskah</strong> tertahan di status <code>menunggu_persetujuan</code> dan <strong>6 naskah</strong> tertahan di status <code>menunggu_ttd</code>. Contoh: ID 2381, 2384, dan 2385 (<em>"Permohonan Pengangsuran Pembayaran Utang Pajak"</em>) tertahan sejak 13 Oktober 2026 (>37 hari).</li>
    <li><strong>Memorandum (Total 6.922)</strong>: Terdapat <strong>18 naskah</strong> tertahan di status <code>menunggu_persetujuan</code> dan <strong>24 naskah</strong> tertahan di status <code>menunggu_ttd</code>. Contoh: ID 2861 (SPMB Benih) tertahan sejak 14 Agustus 2026 (>95 hari).</li>
    <li><strong>Integritas Disposisi</strong>: Kueri relasi <code>tb_disposisi_suratmasuk</code> ke <code>tb_jabatan_assignment</code> membuktikan <strong>0 disposisi tertuju ke penugasan nonaktif</strong>. Rantai disposisi beroperasi secara sehat.</li>
</ul>

<hr style="border: 0; border-top: 1px dashed #cbd5e1; margin: 10px 0;">

<h3>PILAR 2: LOG BACKEND & RUNTIME LARAVEL (PHP EXCEPTIONS)</h3>
<p>
Penelusuran menyeluruh terhadap <strong>195.713 baris berkas log</strong> (<code>storage/logs/laravel.log</code>) mengidentifikasi beberapa pemicu galat fatal:
</p>

<h4>1. Fatal Crash HTTP 500: Missing PHP Extension 'intl' (BUG-01)</h4>
<pre class="code-box">[2026-08-05 00:16:50] local.ERROR: The "intl" PHP extension is required to use the [format] method.
(View: /var/www/resources/views/kotakproses/suratkeluar/show.blade.php) {"userId":846}
Stacktrace:
#0 /var/www/vendor/laravel/framework/src/Illuminate/Support/Number.php(38): Number::ensureIntlExtensionIsInstalled()
#1 /var/www/vendor/laravel/framework/src/Illuminate/Support/Number.php(214): Number::format(52, 0, NULL)
#2 /var/www/resources/views/kotakproses/suratkeluar/show.blade.php: Number::fileSize(52)</pre>
<p>
<strong>Akar Masalah</strong>: Helper bawaan Laravel 12 <code>\Illuminate\Support\Number::fileSize()</code> yang dipakai untuk memformat ukuran berkas lampiran secara mutlak membutuhkan ekstensi C <code>php-intl</code>. Ekstensi ini belum terpasang pada image Docker <code>sipadi-php</code>, menyebabkan halaman detail surat keluar langsung crash HTTP 500 saat menampilkan lampiran.
</p>

<h4>2. Missing Eloquent Relation: 'Karyawan::assignments()' (BUG-03)</h4>
<pre class="code-box">[2026-11-18 10:08:23] local.ERROR: Call to undefined relationship [assignments] on model [App\Models\Karyawan].
#0 /var/www/vendor/laravel/framework/src/Illuminate/Database/Eloquent/Builder.php(939):
   RelationNotFoundException::make(Object(App\Models\Karyawan), 'assignments')</pre>
<p>
<strong>Akar Masalah</strong>: Model <code>App\Models\Karyawan</code> menamai relasinya <code>jabatanAssignments()</code>, namun developer dan skrip pemrosesan latar belakang memanggil <code>$karyawan->load('assignments')</code>. Diperlukan method alias <code>public function assignments()</code> untuk menjamin kompatibilitas.
</p>

<h4>3. Mismatch Kolom Kueri SQL</h4>
<ul>
    <li><strong>244 Kejadian</strong>: <code>Column not found: 1054 Unknown column 'assignment_id' in 'where clause'</code> pada tabel <code>tb_tembusan_disposisi_suratmasuk</code>. Nama kolom fisik yang benar adalah <code>id_karyawan</code>.</li>
    <li><strong>96 Kejadian</strong>: <code>Unknown column 'dilihat_at'</code> pada tabel surat masuk (kolom yang benar: <code>dilihat_tujuan_at</code>).</li>
</ul>

<!-- ==================== PAGE 4: PILAR 4, 5, 6, 7 ==================== -->
<div class="page-break"></div>

<div class="corporate-header">
    <img src="data:image/png;base64,${logoDanantaraBase64}" class="logo-left" alt="Danantara">
    <div class="header-title-box">
        <div class="org-name">PT Sang Hyang Seri &bull; Danantara Indonesia</div>
        <div class="doc-type">LAPORAN AUDIT SISTEM SIPADI (SIKLUS I — BASELINE)</div>
    </div>
    <img src="data:image/png;base64,${logoSHSBase64}" class="logo-right" alt="SHS">
</div>

<h2>3. INVESTIGASI & ANALISIS MENDALAM (PILAR 4, 5, 6, 7)</h2>

<h3>PILAR 4: INTEGRITAS DATA HISTORIS & DUAL-ENGINE ADAPTER</h3>
<p>
Salah satu pencapaian arsitektural terpenting SIPADI adalah transisi dari sistem lama ke sistem terstandardisasi SSOT (<em>Single Source of Truth</em>) per 1 Oktober 2026. Audit membuktikan:
</p>
<ul>
    <li>Tabel aktor persuratan terpusat (<code>tb_document_actors</code>) memiliki <strong>73 record</strong> aktif sejak 01 Oktober 2026 hingga saat ini.</li>
    <li>Sebanyak <strong>2.803 Surat Keluar</strong> dan <strong>6.189 Memorandum</strong> era sebelum Oktober 2026 tidak memiliki baris pada <code>tb_document_actors</code> karena informasi penandatangan masih tersimpan di kolom fisik <code>tb_surat_keluar.penandatangan_id</code> dan <code>tb_memo.penandatangan_id</code>.</li>
</ul>

<div class="callout callout-info">
    <strong>CATATAN ARSITEKTUR (DUAL-ENGINE ADAPTER):</strong>
    Komponen <em>Dual-Engine Read Adapter</em> pada sistem SIPADI merupakan fondasi vital. Logika aplikasi wajib selalu mempertahankan alur fallback: apabila naskah tidak memiliki rekaman di <code>tb_document_actors</code>, sistem harus otomatis membaca penandatangan dari <code>penandatangan_id</code> lama. Mengabaikan adapter ini akan menyebabkan ribuan arsip naskah bersejarah kehilangan identitas penandatangan resminya.
</div>

<hr style="border: 0; border-top: 1px dashed #cbd5e1; margin: 10px 0;">

<h3>PILAR 5: KEAMANAN, KONTROL AKSES, & PROTEKSI IDOR</h3>
<ul>
    <li><strong>Proteksi IDOR (Insecure Direct Object Reference)</strong>: Seluruh endpoint detail dokumen (<code>/suratkeluar/{id}</code>, <code>/memorandum/{id}</code>) dilindungi oleh workflow guard yang memverifikasi apakah akun login merupakan pembuat, pemeriksa, penandatangan, atau penerima disposisi yang sah. Akses dari pihak yang tidak berhak diblokir dengan kode <code>403 Forbidden</code>.</li>
    <li><strong>Isolasi Berkas Storage</strong>: Berkas PDF surat bertanda tangan asli maupun berkas lampiran <strong>TIDAK diekspos melalui tautan publik sembarangan</strong>. Seluruh berkas disajikan secara streaming melalui controller berautentikasi (<code>previewSigned</code>, <code>previewLampiran</code>).</li>
</ul>

<hr style="border: 0; border-top: 1px dashed #cbd5e1; margin: 10px 0;">

<h3>PILAR 6: MESIN RENDERING DOKUMEN & KONTAINER DOCKER</h3>
<ul>
    <li><strong>Runtime PHP</strong>: Menggunakan versi <strong>PHP 8.3.31 (CLI)</strong> di atas Debian 13. Bebas dari kerentanan injeksi argumen Windows CVE-2024-4577 karena berjalan di dalam lingkungan kontainer Linux.</li>
    <li><strong>Headless LibreOffice Engine</strong>: Terpasang versi <strong>LibreOffice 25.2.3.2</strong> di dalam kontainer <code>sipadi-php</code>. Mesin siap mengonversi berkas dokumen naskah secara lokal tanpa ketergantungan API pihak ketiga.</li>
    <li><strong>Kesehatan Direktori Temporer (<code>/tmp</code>)</strong>: Ruang disk yang digunakan hanya 18 GB dari total 1007 GB (<strong>2% Disk Usage</strong>). Terdata 0 berkas lock tertinggal, membuktikan mekanisme pembersihan berkas temporer berjalan bersih.</li>
</ul>

<hr style="border: 0; border-top: 1px dashed #cbd5e1; margin: 10px 0;">

<h3>PILAR 7: KONSISTENSI SESI MULTI-ASSIGNMENT</h3>
<p>
Kueri integritas penugasan jabatan pada <code>tb_jabatan_assignment</code> menemukan anomali pemegang penugasan definitif aktif:
</p>

<table class="audit-table">
    <thead>
        <tr>
            <th>ID Assignment</th>
            <th>Jabatan ID</th>
            <th>Nama Jabatan</th>
            <th>Nama Pegawai Pemegang</th>
            <th>Tipe & Status</th>
            <th>Is Primary</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>1</td>
            <td>1</td>
            <td>Superadmin</td>
            <td>Super Admin</td>
            <td>Definitif &bull; Aktif</td>
            <td><strong>1</strong></td>
        </tr>
        <tr>
            <td>926</td>
            <td>1</td>
            <td>Superadmin</td>
            <td>Admin Operasional</td>
            <td>Definitif &bull; Aktif</td>
            <td><strong>1</strong></td>
        </tr>
        <tr>
            <td>200</td>
            <td>1013</td>
            <td>Staff General Affair (HR & GA)</td>
            <td>Asep Harry Kustantiyo, SH</td>
            <td>Definitif &bull; Aktif</td>
            <td><strong>1</strong></td>
        </tr>
        <tr>
            <td>201</td>
            <td>1013</td>
            <td>Staff General Affair (HR & GA)</td>
            <td>Ria Fajri Fujiastuti, SE</td>
            <td>Definitif &bull; Aktif</td>
            <td><strong>1</strong></td>
        </tr>
    </tbody>
</table>

<p>
<strong>Dampak</strong>: Keberadaan lebih dari satu penugasan definitif aktif dengan <code>is_primary = 1</code> pada jabatan yang sama berpotensi memicu ambiguitas ketika sistem secara otomatis memetakan pejabat penandatangan atau penerima disposisi tingkat jabatan.
</p>

<!-- ==================== PAGE 5: REKOMENDASI & PENGESAHAN ==================== -->
<div class="page-break"></div>

<div class="corporate-header">
    <img src="data:image/png;base64,${logoDanantaraBase64}" class="logo-left" alt="Danantara">
    <div class="header-title-box">
        <div class="org-name">PT Sang Hyang Seri &bull; Danantara Indonesia</div>
        <div class="doc-type">LAPORAN AUDIT SISTEM SIPADI (SIKLUS I — BASELINE)</div>
    </div>
    <img src="data:image/png;base64,${logoSHSBase64}" class="logo-right" alt="SHS">
</div>

<h2>4. REKOMENDASI TINDAK LANJUT & PANDUAN PERBAIKAN (ACTION PLAN)</h2>
<p>
Sesuai kepatuhan pada aturan ketat <strong>ZERO DATABASE WRITES</strong>, perbaikan dilakukan melalui penyesuaian kode aplikasi Laravel dan pemutakhiran konfigurasi Docker tanpa mengubah data atau skema tabel:
</p>

<table class="audit-table">
    <thead>
        <tr>
            <th style="width: 14%;">Prioritas</th>
            <th style="width: 25%;">Target File / Modul</th>
            <th style="width: 36%;">Solusi Rekomendasi Teknis</th>
            <th>Hasil yang Diharapkan</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><span class="badge badge-critical">Prioritas 1</span></td>
            <td><code>Dockerfile</code> kontainer PHP</td>
            <td>Tambahkan paket <code>php8.3-intl</code> saat kompilasi image:
            <br><code>apt-get install -y php8.3-intl</code></td>
            <td>Menghilangkan 100% crash HTTP 500 saat membuka rincian lampiran naskah.</td>
        </tr>
        <tr>
            <td><span class="badge badge-critical">Prioritas 2</span></td>
            <td><code>app/Models/Karyawan.php</code></td>
            <td>Tambahkan method alias relasi:
            <br><code>public function assignments(): HasMany { return $this->jabatanAssignments(); }</code></td>
            <td>Mencegah <code>RelationNotFoundException</code> saat modul memanggil <code>assignments</code>.</td>
        </tr>
        <tr>
            <td><span class="badge badge-high">Prioritas 3</span></td>
            <td>Service Penomoran Dokumen</td>
            <td>Terapkan <em>pessimistic lock</em> pada generator nomor memo:
            <br><code>DB::table('tb_memo')->lockForUpdate()->max('nomor_urut')</code></td>
            <td>Menjamin nomor urut surat unik 100% dan mencegah duplikasi nomor dinas.</td>
        </tr>
        <tr>
            <td><span class="badge badge-high">Prioritas 4</span></td>
            <td>Service Tembusan Disposisi</td>
            <td>Ganti parameter kueri dari <code>assignment_id</code> menjadi <code>id_karyawan</code> sesuai skema fisik tabel.</td>
            <td>Menghilangkan 244 log error <code>Column not found: 1054</code> pada log sistem.</td>
        </tr>
        <tr>
            <td><span class="badge badge-medium">Prioritas 5</span></td>
            <td><code>App\\Console\\Commands</code></td>
            <td>Buat artisan command terjadwal untuk mendeteksi naskah tertahan >3 hari dan kirim reminder otomatis.</td>
            <td>Mengurangi penumpukan 86 dokumen macet di Kotak Proses persuratan.</td>
        </tr>
    </tbody>
</table>

<h3>4.1 Contoh Cuplikan Kode Solusi Penomoran Bebas Race Condition</h3>
<pre class="code-box">DB::transaction(function () use ($memo) {
    // 1. Kunci baris tertinggi dengan lockForUpdate untuk mencegah pembacaan paralel
    $lastUrut = DB::table('tb_memo')
        ->where('kodenaskah_id', $memo->kodenaskah_id)
        ->whereYear('tanggal_memo', Carbon::parse($memo->tanggal_memo)->year)
        ->lockForUpdate()
        ->max('nomor_urut');

    // 2. Tambahkan nomor urut baru secara atomik
    $nextUrut = ($lastUrut ?? 0) + 1;
    $memo->nomor_urut = $nextUrut;
    $memo->nomor_memo = $this->formatNomorMemo($memo, $nextUrut);
    $memo->save();
});</pre>

<h2>5. KESIMPULAN AUDIT SISTEM</h2>
<p>
Secara keseluruhan, aplikasi <strong>SIPADI</strong> menunjukkan kematangan arsitektur yang sangat baik dengan isolasi keamanan akses yang kuat dan dukungan konversi dokumen kontainer yang stabil. Temuan-temuan kritis yang diidentifikasi dapat diselesaikan secara tuntas melalui langkah perbaikan kode dan Dockerfile yang terukur tanpa mengubah data maupun skema basis data.
</p>

</body>
</html>
`;

fs.writeFileSync(htmlPath, htmlContent, 'utf8');
console.log('Sang Hyang Seri Themed HTML Report generated:', htmlPath);

console.log('--- 3. COMPILING A4 PDF VIA MICROSOFT EDGE HEADLESS ---');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfPath}" --print-to-pdf-no-header file:///${htmlPath.replace(/\\/g, '/')}`;

try {
    execSync(edgeCmd, { stdio: 'inherit' });
    const stats = fs.statSync(pdfPath);
    console.log(`SUCCESS! Complete Audit PDF generated: ${pdfPath} (${(stats.size / 1024).toFixed(1)} KB)`);
} catch(err) {
    console.error('Error generating PDF:', err);
}

console.log('--- 4. COMPILING WORD DOCUMENT (.DOC) ---');
fs.writeFileSync(docPath, htmlContent, 'utf8');
const docStats = fs.statSync(docPath);
console.log(`SUCCESS! Word Document generated: ${docPath} (${(docStats.size / 1024).toFixed(1)} KB)`);

console.log('--- AUDIT REPORT BUILD COMPLETE! ---');
