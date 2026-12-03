const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const previewDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const screenshotPath = path.join(previewDir, 'preview_canva_cover_refined.png');

// Convert logos to base64 for reliable rendering in standalone HTML
const logoDanantaraBase64 = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/assets/logo_danantara_indonesia.png').toString('base64');
const logoSHSBase64 = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/assets/logo_sang_hyang_seri_persero.png').toString('base64');

const coverHtml = `
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            background: #ffffff;
            margin: 0;
            padding: 0;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
        }
        .canva-cover-container {
            width: 100%;
            height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            background: #ffffff;
        }

        /* TOP BLUE SECTION */
        .cover-top-blue {
            height: 58%;
            background: linear-gradient(145deg, #02539a 0%, #006ebc 60%, #0080d6 100%);
            position: relative;
            padding: 38px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            color: #ffffff;
        }

        /* Abstract Circle Graphics */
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

        /* TOP HEADER ROW: LOGOS & EDITION */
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

        /* HERO TITLE SECTION */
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
            color: #84cc16; /* Lime Green Dot */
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

        /* VIBRANT GREEN SEPARATOR STRIPE */
        .cover-stripe-green {
            height: 5px;
            width: 100%;
            background: #84cc16;
            flex-shrink: 0;
            z-index: 3;
        }

        /* BOTTOM WHITE SECTION */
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

        /* 4 COLUMN GRID */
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

        /* FOOTER */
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
    </style>
</head>
<body>
    <div class="canva-cover-container">
        <!-- TOP BLUE SECTION -->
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

        <!-- GREEN STRIPE -->
        <div class="cover-stripe-green"></div>

        <!-- BOTTOM WHITE SECTION -->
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
</body>
</html>
`;

const tmpCoverPath = path.join(previewDir, 'scratch', 'test_canva_cover.html');
fs.writeFileSync(tmpCoverPath, coverHtml, 'utf8');

execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=850,1200 --screenshot="${screenshotPath}" file:///${tmpCoverPath.replace(/\\/g, '/')}`, { stdio: 'inherit' });
console.log('Re-rendered larger logos Canva cover preview');
