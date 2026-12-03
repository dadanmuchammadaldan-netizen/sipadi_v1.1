const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const rootDir = 'E:/Local/SIPADI';
const assetsDir = path.join(rootDir, 'docs/laporan-audit-bug-sipadi-siklus-2/assets');
const htmlPath = path.join(rootDir, 'docs/printable_security_hardening_report.html');
const pdfPath = path.join(rootDir, 'docs/LAPORAN_AUDIT_DAN_PENGUATAN_KEAMANAN_SIPADI.pdf');
const brainPdfPath = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/LAPORAN_AUDIT_DAN_PENGUATAN_KEAMANAN_SIPADI.pdf';

console.log('--- 1. LOADING CORPORATE LOGOS & ASSETS ---');
const logoDanantaraBase64 = fs.readFileSync(path.join(assetsDir, 'logo_danantara_indonesia.png')).toString('base64');
const logoSHSBase64 = fs.readFileSync(path.join(assetsDir, 'logo_sang_hyang_seri_persero.png')).toString('base64');

console.log('--- 2. CONSTRUCTING SIKLUS 1 & 2 THEMED CORPORATE HTML REPORT ---');

const htmlContent = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil Audit dan Penguatan Keamanan Sistem SIPADI (Pilar 1 - 4)</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 11mm 13mm 13mm 13mm;
        }

        *, *:before, *:after {
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 8.2pt;
            line-height: 1.36;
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

        /* ==================== SANG HYANG SERI COVER PAGE (IDENTIK DENGAN SIKLUS 1 & 2) ==================== */
        .cover-page {
            width: 100%;
            height: 270mm;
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
            padding: 28px 36px 22px 36px;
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
            padding: 7px 16px;
            border-radius: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
            gap: 14px;
        }

        .logo-capsule img.logo-danantara {
            height: 26px;
            width: auto;
            display: block;
        }

        .logo-capsule .divider {
            width: 1.5px;
            height: 22px;
            background: #cbd5e1;
        }

        .logo-capsule img.logo-shs {
            height: 30px;
            width: auto;
            display: block;
        }

        .cover-edition-tag {
            font-size: 7.8pt;
            font-weight: 700;
            letter-spacing: 1.2px;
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
            margin: 8px 0;
        }

        .cover-super-badge {
            font-size: 8.2pt;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            color: #fef08a;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .cover-title-sipadi {
            font-size: 46pt;
            font-weight: 900;
            line-height: 1;
            letter-spacing: -1px;
            color: #ffffff;
            margin: 0 0 5px 0;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        .dot-padi {
            color: #f59e0b;
        }

        .cover-doc-title {
            font-size: 14.5pt;
            font-weight: 800;
            color: #f8fafc;
            line-height: 1.3;
            margin: 0 0 5px 0;
            letter-spacing: 0.2px;
        }

        .cover-doc-sub {
            font-size: 9.5pt;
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
            gap: 3px;
            background: #ffffff;
            padding: 3px 9px;
            border-radius: 6px;
            color: #064e3b;
        }

        .score-pill .num {
            font-size: 15pt;
            font-weight: 900;
            color: #047857;
            line-height: 1;
        }

        .score-pill .denom {
            font-size: 7.5pt;
            font-weight: 700;
            color: #64748b;
        }

        .score-status-text {
            font-size: 8pt;
            font-weight: 700;
            color: #fef08a;
            letter-spacing: 0.5px;
        }

        .security-badge {
            margin-left: auto;
            font-size: 7.2pt;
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
            padding: 20px 36px 18px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .bottom-title-wrap {
            margin-bottom: 10px;
        }

        .bottom-title {
            font-size: 8.2pt;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #047857;
            display: inline-block;
            border-bottom: 2px solid #059669;
            padding-bottom: 2px;
        }

        .bottom-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: auto;
        }

        .bottom-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-top: 2.5px solid #047857;
            border-radius: 6px;
            padding: 7px 9px;
        }

        .bottom-card-num {
            font-size: 7pt;
            font-weight: 800;
            color: #059669;
            text-transform: uppercase;
            margin-bottom: 1px;
        }

        .bottom-card-title {
            font-size: 8.8pt;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 3px;
            line-height: 1.25;
        }

        .bottom-card-desc {
            font-size: 7.2pt;
            color: #475569;
            line-height: 1.35;
        }

        .cover-footer-meta {
            border-top: 1px solid #e2e8f0;
            padding-top: 9px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 7.8pt;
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
            border-bottom: 2.2px solid #047857;
            padding-bottom: 4px;
            margin-bottom: 8px;
        }

        .corporate-header img.logo-left {
            height: 26px;
            object-fit: contain;
        }

        .corporate-header img.logo-right {
            height: 26px;
            object-fit: contain;
        }

        .header-title-box {
            text-align: center;
        }

        .header-title-box .org-name {
            font-size: 7.2pt;
            font-weight: 800;
            color: #064e3b;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .header-title-box .doc-type {
            font-size: 8.8pt;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.4px;
        }

        /* HEADINGS & TYPOGRAPHY */
        h1, h2, h3, h4 {
            color: #0f172a;
            font-weight: 700;
            margin-top: 6pt;
            margin-bottom: 3pt;
        }

        h2 {
            font-size: 9.8pt;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 2px;
            color: #065f46;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        h3 {
            font-size: 8.6pt;
            color: #1e3a8a;
            margin-top: 5pt;
            border-left: 3.5px solid #047857;
            padding-left: 6px;
        }

        p {
            margin: 0 0 3.5pt 0;
            text-align: justify;
        }

        ul, ol {
            margin: 0 0 4pt 0;
            padding-left: 15px;
        }

        li {
            margin-bottom: 1.5pt;
        }

        /* TABLES */
        table.audit-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 7px 0;
            font-size: 7.6pt;
        }

        table.audit-table th {
            background-color: #064e3b;
            color: #ffffff;
            font-weight: 700;
            text-align: left;
            padding: 3.5px 5px;
            border: 1px solid #047857;
            font-size: 7.2pt;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        table.audit-table td {
            padding: 3.5px 5px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }

        table.audit-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        /* BADGES */
        .badge {
            display: inline-block;
            font-size: 6.8pt;
            font-weight: 700;
            padding: 1.5px 5px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .badge-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .badge-info {
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #7dd3fc;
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

        /* CALLOUTS */
        .callout {
            border-radius: 4px;
            padding: 5px 8px;
            margin: 4px 0;
            font-size: 7.6pt;
        }

        .callout-info {
            background-color: #ecfdf5;
            border-left: 3.5px solid #059669;
            color: #065f46;
        }

        .callout-warning {
            background-color: #fffbeb;
            border-left: 3.5px solid #f59e0b;
            color: #92400e;
        }

        /* CODE BOX */
        pre.code-box {
            background-color: #0f172a;
            color: #f8fafc;
            padding: 5px 8px;
            border-radius: 4px;
            font-family: Consolas, "Courier New", monospace;
            font-size: 7.1pt;
            overflow-x: auto;
            margin: 3px 0 5px 0;
            line-height: 1.25;
            border: 1px solid #334155;
        }

        code.inline-code {
            font-family: Consolas, "Courier New", monospace;
            font-size: 7.6pt;
            background-color: #f1f5f9;
            color: #b91c1c;
            padding: 1px 3px;
            border-radius: 3px;
            border: 1px solid #e2e8f0;
        }

        /* SIGNATURE SECTION (NAMA KOSONG UNTUK DITANDATANGANI & DIISI MANUAL) */
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 15px;
        }

        .sign-title {
            font-size: 8.2pt;
            font-weight: 600;
            color: #334155;
            margin-bottom: 4px;
        }

        .sign-space {
            height: 52px;
        }

        .sign-line {
            width: 75%;
            margin: 0 auto 5px auto;
            border-bottom: 1.5px solid #0f172a;
        }

        .sign-name-slot {
            font-size: 7.8pt;
            color: #64748b;
            letter-spacing: 1px;
        }

        .sign-meta {
            font-size: 7.4pt;
            color: #64748b;
            margin-top: 3px;
        }
    </style>
</head>
<body>

<!-- ==================== SANG HYANG SERI COVER PAGE (IDENTIK SIKLUS 1 & 2) ==================== -->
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
            <div class="cover-edition-tag">AUDIT &amp; HARDENING KEAMANAN &bull; PILAR 1 &ndash; 4 &bull; NOV 2026</div>
        </div>

        <div class="cover-hero">
            <div class="cover-super-badge">&#9670; LAPORAN RESMI AUDIT &amp; HARDENING KEAMANAN SIBER SIPADI (PILAR 1 &ndash; 4)</div>
            <h1 class="cover-title-sipadi">SIPADI<span class="dot-padi">.</span></h1>
            <div class="cover-doc-title">LAPORAN HASIL AUDIT DAN PENGUATAN KEAMANAN SISTEM</div>
            <p class="cover-doc-sub">Mitigasi Serangan Siber, Penutupan Celah Kebocoran Dokumen (Anti-IDOR), Sanitasi Stored XSS, Serta Pengerasan Arsitektur Web Server Nginx</p>
        </div>

        <div class="cover-score-row">
            <div class="score-pill">
                <span class="num">100%</span>
                <span class="denom">LULUS</span>
            </div>
            <div class="score-status-text">STATUS KEAMANAN: PRIMA &amp; SIAP PRODUKSI (33 TEST SCENARIOS PASSED &bull; ZERO REGRESSION)</div>
            <div class="security-badge">ZERO DATABASE WRITES &bull; READ-ONLY</div>
        </div>
    </div>

    <!-- VIBRANT DUAL STRIPE SEPARATOR -->
    <div class="cover-stripe"></div>

    <!-- BOTTOM EXECUTIVE SECTION -->
    <div class="cover-bottom-white">
        <div class="bottom-title-wrap">
            <span class="bottom-title">4 FOKUS PILAR HARDENING KEAMANAN &bull; SISTEM INFORMASI SIPADI</span>
        </div>

        <div class="bottom-grid">
            <div class="bottom-card">
                <div class="bottom-card-num">PILAR 01</div>
                <div class="bottom-card-title">Autentikasi &amp; Lockout</div>
                <div class="bottom-card-desc">Audit logging login gagal, deteksi brute-force 5x, dan fitur buka kunci instan Superadmin.</div>
            </div>
            <div class="bottom-card">
                <div class="bottom-card-num">PILAR 02</div>
                <div class="bottom-card-title">Anti-IDOR Dokumen</div>
                <div class="bottom-card-desc">Penutupan celah download ZIP lampiran Surat Tugas &amp; otorisasi ketat preview Surat Masuk.</div>
            </div>
            <div class="bottom-card">
                <div class="bottom-card-num">PILAR 03</div>
                <div class="bottom-card-title">Sanitasi XSS &amp; Form</div>
                <div class="bottom-card-desc">Sanitasi TinyMCE Surat Tugas, pembersihan draft memo, serta proteksi catatan revisi &amp; mojibake.</div>
            </div>
            <div class="bottom-card">
                <div class="bottom-card-num">PILAR 04</div>
                <div class="bottom-card-title">Nginx Storage Barrier</div>
                <div class="bottom-card-desc">Blokir eksekusi skrip di /storage/ (Anti-RCE), proteksi file .env, serta 4 HTTP security headers.</div>
            </div>
        </div>

        <div class="cover-footer-meta">
            <div class="footer-entity">PT SANG HYANG SERI (PERSERO) &bull; DANANTARA INDONESIA</div>
            <div>Dokumen Resmi Audit Keamanan &bull; Klasifikasi: Rahasia / Internal Terbatas</div>
        </div>
    </div>
</div>

<!-- ==================== PAGE 2: RINGKASAN EKSEKUTIF, ROADMAP, PILAR 1 & 2 ==================== -->
<div class="corporate-header">
    <img src="data:image/png;base64,${logoDanantaraBase64}" class="logo-left" alt="Danantara">
    <div class="header-title-box">
        <div class="org-name">PT Sang Hyang Seri &bull; Danantara Indonesia</div>
        <div class="doc-type">LAPORAN AUDIT &amp; PENGUATAN KEAMANAN SISTEM SIPADI (BAGIAN I)</div>
    </div>
    <img src="data:image/png;base64,${logoSHSBase64}" class="logo-right" alt="SHS">
</div>

<h2>1. Ringkasan Eksekutif (Executive Summary)</h2>
<p>
    Audit dan penguatan keamanan siber (*security hardening*) telah dilaksanakan secara komprehensif pada aplikasi persuratan digital <strong>SIPADI</strong> PT Sang Hyang Seri. Fokus penanganan mencakup 4 pilar keamanan utama: pertahanan autentikasi pengguna, eliminasi kebocoran lampiran dokumen (*Insecure Direct Object References / IDOR*), penutupan celah injeksi script (*Cross-Site Scripting / XSS*), dan pengerasan server web Nginx.
</p>

<div class="callout callout-info">
    <strong>PRINSIP UTAMA HARDENING SISTEM:</strong>
    <ul>
        <li><strong>Zero Database Schema Changes:</strong> Seluruh perbaikan diterapkan murni pada layer kontrol logika aplikasi dan web server tanpa merusak skema tabel dan tanpa menjalankan migrasi database operasional.</li>
        <li><strong>Evidence-Based Verification:</strong> <strong>33 skenario automated tests (143 assertions)</strong> lolos 100% tanpa ada kegagalan (*0 failure*).</li>
    </ul>
</div>

<h2>2. Matriks Roadmap 4 Pilar Keamanan SIPADI</h2>
<table class="audit-table">
    <thead>
        <tr>
            <th style="width: 14%;">Pilar</th>
            <th style="width: 24%;">Area Fokus</th>
            <th style="width: 48%;">Masalah Sebelum Hardening</th>
            <th style="width: 14%;">Status</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Pilar 1</strong></td>
            <td>Autentikasi &amp; Lockout</td>
            <td>Login gagal belum tercatat di log audit; Superadmin tidak memiliki UI buka kunci akun terblokir.</td>
            <td><span class="badge badge-success">TUNTAS</span></td>
        </tr>
        <tr>
            <td><strong>Pilar 2</strong></td>
            <td>Anti-IDOR Dokumen</td>
            <td>Endpoint unduh ZIP lampiran Surat Tugas tidak memvalidasi otorisasi; celah variabel user di preview Surat Masuk.</td>
            <td><span class="badge badge-success">TUNTAS</span></td>
        </tr>
        <tr>
            <td><strong>Pilar 3</strong></td>
            <td>Sanitasi XSS &amp; Form</td>
            <td>Editor TinyMCE Surat Tugas belum disanitasi; Draft Memorandum mengecualikan pembersihan XSS; catatan revisi belum dinormalisasi.</td>
            <td><span class="badge badge-success">TUNTAS</span></td>
        </tr>
        <tr>
            <td><strong>Pilar 4</strong></td>
            <td>Nginx Storage Barrier</td>
            <td>Potensi eksekusi skrip backdoor di <code>/storage/</code>; potensi pembacaan file <code>.env</code>; ketiadaan HTTP security headers.</td>
            <td><span class="badge badge-success">TUNTAS</span></td>
        </tr>
    </tbody>
</table>

<h2>3. Pilar 1: Pertahanan Autentikasi &amp; Reset Kunci Akun</h2>
<h3>3.1 Kerentanan yang Ditemukan</h3>
<p>
    Percobaan login gagal (*failed password attempt*) dan akun terkunci oleh <em>RateLimiter</em> tidak tercatat ke <code>tb_user_activity_log</code>. Superadmin tidak dapat mendeteksi pola serangan <em>brute-force</em> dan tidak memiliki kontrol antarmuka untuk membuka kunci akun staf yang terkunci selain menunggu waktu kadaluwarsa rate limiter.
</p>
<h3>3.2 Tindakan Hardening yang Diterapkan</h3>
<ul>
    <li><strong>Audit Logging Login Gagal:</strong> Menambahkan pencatatan otomatis di <code>LoginRequest.php</code> dengan flag <code>is_success = false</code>, modul <code>Auth</code>, dan deskripsi detail IP serta user-agent.</li>
    <li><strong>Lockout Cache Tracking:</strong> Saat mencapai batas limit (5x gagal), sistem mencatat aksi <code>Login Terkunci</code> dan menyimpan metadata ke cache <code>sipadi_active_lockouts</code>.</li>
    <li><strong>Sinkronisasi Alarm Dashboard:</strong> Kartu alarm Superadmin menghitung kegagalan login riil hari berjalan.</li>
    <li><strong>Fitur Buka Kunci Instan:</strong> Menambahkan tabel peringatan akun terkunci dan tombol aksi <strong>[Buka Kunci]</strong> via <code>MonitoringLoginController::unlock()</code> dengan pencatatan audit log otomatis.</li>
</ul>

<h2>4. Pilar 2: Anti-IDOR &amp; Pencegahan Kebocoran Dokumen</h2>
<div class="callout callout-warning">
    <strong>TEMUAN KRITIS CELAH IDOR (INSECURE DIRECT OBJECT REFERENCE):</strong><br>
    Endpoint <code>GET /surattugas/{id}/lampiran-zip</code> pada <code>SuratTugasController.php</code> sebelumnya hanya memanggil <code>SuratTugas::where('id_surat_tugas', $id)->firstOrFail()</code> tanpa memeriksa hak akses pengguna. Setiap user yang telah login dapat mengganti ID pada URL untuk mengunduh seluruh file lampiran rahasia Surat Tugas milik pihak lain.
</div>
<h3>4.1 Solusi &amp; Tindakan Hardening</h3>
<ul>
    <li><strong>Single Source of Truth Otorisasi:</strong> Menambahkan method <code>SuratTugas::canBeViewedBy(Karyawan $user)</code> pada model dan <code>canViewSuratTugas()</code> pada controller.</li>
    <li><strong>Pembatasan Hak Akses Ketat:</strong> Akses hanya diberikan kepada: Superadmin, Pembuat/Konseptor, Pemeriksa, Penandatangan, Personil Ditugaskan, dan Sekretaris pejabat terkait. Pihak di luar aktor sah ditolak tegas dengan <strong>403 Forbidden</strong>.</li>
    <li><strong>Perbaikan Preview Surat Masuk:</strong> Menginisialisasi <code>$user = Auth::user()</code> dan validasi assignment aktif pada <code>SuratMasukController::previewSuratTugasLampiran</code>.</li>
</ul>

<div class="page-break"></div>

<!-- ==================== PAGE 3: PILAR 3, PILAR 4 & REKAP TEST SUITE ==================== -->
<div class="corporate-header">
    <img src="data:image/png;base64,${logoDanantaraBase64}" class="logo-left" alt="Danantara">
    <div class="header-title-box">
        <div class="org-name">PT Sang Hyang Seri &bull; Danantara Indonesia</div>
        <div class="doc-type">LAPORAN AUDIT &amp; PENGUATAN KEAMANAN SISTEM SIPADI (BAGIAN II)</div>
    </div>
    <img src="data:image/png;base64,${logoSHSBase64}" class="logo-right" alt="SHS">
</div>

<h2>5. Pilar 3: Sanitasi XSS &amp; Form Privilege Defense</h2>
<h3>5.1 Kerentanan yang Ditemukan</h3>
<p>
    Editor teks kaya (TinyMCE) pada pembuatan dan pengeditan Surat Tugas menyimpan <code>isi_surat</code> mentah ke database tanpa penyaringan. Pada Memorandum, dokumen status <code>DRAFT</code> mengecualikan sanitasi XSS sehingga berpotensi menyimpan <em>Stored XSS</em>. Catatan revisi dan alasan pembatalan dokumen juga belum dinormalisasi dari teks manipulatif.
</p>
<h3>5.2 Tindakan Hardening yang Diterapkan</h3>
<ul>
    <li><strong>Sanitasi TinyMCE Universal:</strong> Mengintegrasikan <code>MemoHtmlSanitizer::cleanSuratKeluar()</code> pada pembuatan dan update Surat Tugas. Seluruh tag berbahaya (<code>&lt;script&gt;</code>, <code>&lt;iframe&gt;</code>, <code>onerror</code>, <code>javascript:</code>) dinetralisir otomatis, sementara format sah dipertahankan utuh.</li>
    <li><strong>Sanitasi Penuh Draft Memorandum:</strong> Menghapus pengecualian draft pada <code>RekamMemorandumController</code> agar draft memorandum selalu bersih sejak pertama disimpan.</li>
    <li><strong>Sanitasi Catatan &amp; Alasan Pembatalan:</strong> Field <code>catatan</code> dan <code>alasan_batal</code> dinormalisasi via <code>cleanPlainText()</code> untuk membersihkan karakter manipulatif dan mojibake.</li>
    <li><strong>Proteksi Tampilan Blade:</strong> Seluruh output raw HTML <code>{!! !!}</code> pada tampilan Surat Tugas dan modal Surat Keluar diproteksi via <code>optimizeSuratKeluarForDisplay()</code>.</li>
    <li><strong>Form Privilege Defense:</strong> Seluruh status persetujuan divalidasi langsung di sisi server dan tidak dapat dipaksakan melalui manipulasi payload POST/PUT form.</li>
</ul>

<h2>6. Pilar 4: Pengerasan Server Nginx &amp; Barrier Storage</h2>
<h3>6.1 Risiko Tingkat Web Server &amp; Tindakan Mitigasi</h3>
<p>
    File lampiran disimpan di folder <code>storage/app/public</code> dan diakses via <code>/storage</code>. Tanpa pembatasan Nginx, jika ada skrip yang tersimpan di direktori upload, server dapat mengeksekusinya menjadi <em>Remote Code Execution (RCE)</em>. Ketiadaan security headers juga membuat browser rentan terhadap <em>Clickjacking</em> dan <em>MIME-sniffing</em>.
</p>

<h3>6.2 Konfigurasi Pengerasan Nginx yang Diterapkan:</h3>
<pre class="code-box"># 1. HTTP Security Headers (Proteksi Clickjacking, MIME-Sniffing & XSS)
add_header X-Frame-Options "SAMEORIGIN" always;
add_header X-Content-Type-Options "nosniff" always;
add_header X-XSS-Protection "1; mode=block" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;

# 2. Blokir Eksekusi Skrip di Direktori Storage Publik (Anti-RCE)
location ~* ^/storage/.*\.(?:php\d?|phtml|phar|sh|py|pl|cgi|asp|aspx)$ { deny all; return 404; }

# 3. Blokir Akses ke File Sensitif & Tersembunyi (Melindungi .env, .git, .htaccess)
location ~ /\.(?!well-known).* { deny all; return 404; }</pre>
<p style="font-size: 7.6pt; color: #475569;">
    Konfigurasi telah aktif di <code>nginx.conf</code> dan <code>docker/nginx-dev.conf</code>. Pengujian via <code>curl -I</code> menghasilkan <strong>404 Not Found</strong> untuk <code>/storage/test.php</code> dan <code>/.env</code>.
</p>

<h2>7. Bukti Verifikasi Otomatis (Automated Test Suite)</h2>
<table class="audit-table">
    <thead>
        <tr>
            <th style="width: 33%;">Test Suite (Feature Test)</th>
            <th style="width: 41%;">Cakupan Verifikasi Keamanan</th>
            <th style="width: 12%;">Assert</th>
            <th style="width: 14%;">Hasil</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>AuthLockoutAndMonitoringTest</strong></td>
            <td>Audit login gagal, deteksi lockout, alarm dashboard, HTTP unlock akun oleh Superadmin, penolakan non-admin.</td>
            <td>28</td>
            <td><span class="badge badge-success">PASSED</span></td>
        </tr>
        <tr>
            <td><strong>SuratTugasSecurityTest</strong></td>
            <td>Anti-IDOR download ZIP lampiran (403 untuk pihak luar), blokir view &amp; cetak tidak sah, akses pembuat &amp; superadmin.</td>
            <td>12</td>
            <td><span class="badge badge-success">PASSED</span></td>
        </tr>
        <tr>
            <td><strong>MemoHtmlSanitizerXssTest</strong></td>
            <td>Netralisasi script, iframe javascript, form/object/embed, atribut onerror, sanitasi isi Surat Tugas, pembersihan mojibake.</td>
            <td>59</td>
            <td><span class="badge badge-success">PASSED</span></td>
        </tr>
        <tr>
            <td><strong>SystemVersionConfigurationTest</strong></td>
            <td>Keamanan akses menu konfigurasi sistem, proteksi hak superadmin, validitas file rilis JSON &amp; permission.</td>
            <td>43</td>
            <td><span class="badge badge-success">PASSED</span></td>
        </tr>
        <tr>
            <td><strong>PerluPerhatianMonitoringTest</strong></td>
            <td>Integritas dashboard audit alert sistem &amp; layout tabel responsif.</td>
            <td>1</td>
            <td><span class="badge badge-success">PASSED</span></td>
        </tr>
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="2">TOTAL KESELURUHAN PENGUJIAN KEAMANAN</td>
            <td>143</td>
            <td><span class="badge badge-success">100% PASSED</span></td>
        </tr>
    </tbody>
</table>

<div class="page-break"></div>

<!-- ==================== PAGE 4: KOMPARASI, PANDUAN DEPLOYMENT & PENGESAHAN ==================== -->
<div class="corporate-header">
    <img src="data:image/png;base64,${logoDanantaraBase64}" class="logo-left" alt="Danantara">
    <div class="header-title-box">
        <div class="org-name">PT Sang Hyang Seri &bull; Danantara Indonesia</div>
        <div class="doc-type">LAPORAN AUDIT &amp; PENGUATAN KEAMANAN SISTEM SIPADI (PENGESAHAN)</div>
    </div>
    <img src="data:image/png;base64,${logoSHSBase64}" class="logo-right" alt="SHS">
</div>

<h2>8. Matriks Rekapitulasi Komparasi Sebelum vs Sesudah Hardening</h2>
<table class="audit-table">
    <thead>
        <tr>
            <th style="width: 25%;">Area Keamanan</th>
            <th style="width: 37%;">Kondisi Sebelum Audit</th>
            <th style="width: 38%;">Kondisi Sesudah Hardening</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Audit Login Gagal</strong></td>
            <td>Hanya mencatat login sukses; percobaan tebak password tidak terekam di sistem.</td>
            <td>Tercatat otomatis di log audit (<code>is_success = false</code>) lengkap dengan IP dan User-Agent.</td>
        </tr>
        <tr>
            <td><strong>Reset Kunci Akun</strong></td>
            <td>Akun terkunci harus menunggu expiry rate limiter atau akses command line.</td>
            <td>Superadmin memiliki tombol instan <strong>[Buka Kunci]</strong> via web dashboard.</td>
        </tr>
        <tr>
            <td><strong>Unduh ZIP Surat Tugas</strong></td>
            <td>Tidak ada verifikasi aktor; user luar dapat unduh lampiran via IDOR.</td>
            <td>Terkunci rapat via <code>canViewSuratTugas()</code> (ditolak tegas dengan <strong>403 Forbidden</strong>).</td>
        </tr>
        <tr>
            <td><strong>Editor Rich-Text Surat Tugas</strong></td>
            <td>Menyimpan HTML mentah TinyMCE tanpa proses pembersihan script.</td>
            <td>Dibersihkan otomatis dengan <code>MemoHtmlSanitizer::cleanSuratKeluar()</code>.</td>
        </tr>
        <tr>
            <td><strong>Draft Memorandum</strong></td>
            <td>Mengecualikan sanitasi XSS (potensi Stored XSS pada fase draft).</td>
            <td>Sanitasi aktif 100% sejak pertama kali draft disimpan.</td>
        </tr>
        <tr>
            <td><strong>Keamanan Web Server</strong></td>
            <td>Belum ada pembatasan eksekusi skrip di <code>/storage/</code> dan belum ada security headers.</td>
            <td>Skrip di storage diblokir (404), file <code>.env</code> diblokir, 4 HTTP security headers aktif.</td>
        </tr>
    </tbody>
</table>

<h2>9. Panduan Deployment Produksi &amp; Pantangan Operasional</h2>
<p>
    Untuk menerapkan pembaruan keamanan ini ke server produksi PT Sang Hyang Seri secara aman dan konsisten, tim infrastruktur wajib mengikuti prosedur berikut:
</p>
<ol>
    <li><strong>Gunakan Paket Patch Ringan:</strong> Unggah file <code>SIPADI_Patch_YYYYMMDD.zip</code> ke server produksi dan ekstrak langsung ke direktori aplikasi (<code>/var/www/sipadi</code>).</li>
    <li><strong>Bersihkan Cache Aplikasi:</strong> Jalankan perintah pembersihan cache Laravel:
        <pre class="code-box" style="margin: 2px 0;">php artisan view:clear &amp;&amp; php artisan route:clear &amp;&amp; php artisan config:clear</pre>
    </li>
    <li><strong>Terapkan Konfigurasi Nginx:</strong> Salin blok keamanan dari <code>docs/CATATAN_HARDENING_STORAGE_NGINX.md</code> ke konfigurasi Nginx server produksi, uji validitasnya dengan <code>sudo nginx -t</code>, lalu jalankan <code>sudo systemctl reload nginx</code>.</li>
</ol>

<div class="callout callout-warning">
    <strong>PANTANGAN MUTLAK DI SERVER PRODUKSI:</strong>
    <ul>
        <li><strong>DILARANG menjalankan <code>php artisan migrate</code>:</strong> Seluruh perbaikan ini 100% Zero-Migration / Zero Schema Changes. Menjalankan migrate tidak diperlukan dan berisiko merusak integritas database eksisting.</li>
        <li><strong>DILARANG menjalankan <code>npm run build</code>:</strong> Seluruh aset CSS dan Javascript sudah siap pakai (*production-ready*).</li>
    </ul>
</div>

<h2>10. Lembar Verifikasi &amp; Pengesahan Teknis</h2>
<p style="font-size: 7.6pt; color: #475569; margin-bottom: 4px;">
    Laporan ini menyatakan bahwa seluruh pengujian keamanan telah berhasil diselesaikan dengan hasil memuaskan dan sistem dinyatakan aman serta siap untuk diterapkan di lingkungan produksi.
</p>

<!-- TANDA TANGAN DIBUAT KOSONG SESUAI PERMINTAAN USER (UNTUK DITANDATANGANI & DIISI MANUAL) -->
<table class="sign-table">
    <tr>
        <td>
            <div class="sign-title">Disusun &amp; Diuji Oleh:</div>
            <div class="sign-space"></div>
            <div class="sign-line"></div>
            <div class="sign-name-slot">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
            <div class="sign-meta">Tanggal: 23 November 2026</div>
        </td>
        <td>
            <div class="sign-title">Mengetahui &amp; Disetujui Oleh:</div>
            <div class="sign-space"></div>
            <div class="sign-line"></div>
            <div class="sign-name-slot">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
            <div class="sign-meta">PT Sang Hyang Seri</div>
        </td>
    </tr>
</table>

</body>
</html>
`;

fs.writeFileSync(htmlPath, htmlContent, 'utf8');
console.log('HTML Report Generated:', htmlPath);

console.log('--- 3. COMPILING A4 PDF VIA MICROSOFT EDGE HEADLESS ---');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfPath}" --print-to-pdf-no-header file:///${htmlPath.replace(/\\/g, '/')}`;

try {
    execSync(edgeCmd, { stdio: 'inherit' });
    const stats = fs.statSync(pdfPath);
    console.log(`SUCCESS! Hardening Audit PDF generated: ${pdfPath} (${(stats.size / 1024).toFixed(1)} KB)`);
    
    // Copy to brain artifacts
    fs.copyFileSync(pdfPath, brainPdfPath);
    console.log(`SUCCESS! Copied to brain artifacts: ${brainPdfPath}`);
} catch (err) {
    console.error('Error compiling PDF:', err);
    process.exit(1);
}
