<?php

require __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);

$logoPath = __DIR__ . '/../public/images/logo_shs_transparent.png';
$logoBase64 = '';
if (file_exists($logoPath)) {
    $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
}

$html = <<<'HTML'
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Audit & Penguatan Keamanan Sistem SIPADI</title>
    <style>
        @page {
            margin: 1.1cm 1.3cm 1.3cm 1.3cm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 8.6pt;
            line-height: 1.36;
            margin: 0;
            padding: 0;
        }

        /* ================= COVER PAGE STYLING ================= */
        .cover-page {
            box-sizing: border-box;
            padding: 25px 10px 0 10px;
        }
        .cover-top-table {
            width: 100%;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 12px;
        }
        .cover-logo {
            width: 72px;
            height: auto;
        }
        .cover-company {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .cover-dept {
            font-size: 9pt;
            color: #0284c7;
            font-weight: bold;
            margin-top: 2px;
        }
        .cover-hero {
            margin-top: 90px;
            margin-bottom: 45px;
        }
        .cover-tag {
            display: inline-block;
            background-color: #0284c7;
            color: #ffffff;
            font-size: 8.2pt;
            font-weight: bold;
            padding: 3.5px 10px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 14px;
        }
        .cover-title {
            font-size: 20pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.25;
            margin: 0 0 12px 0;
            text-transform: uppercase;
        }
        .cover-subtitle {
            font-size: 10pt;
            color: #475569;
            line-height: 1.45;
            margin: 0;
            max-width: 95%;
        }
        .cover-divider {
            width: 65px;
            height: 3.5px;
            background-color: #0284c7;
            margin: 18px 0;
        }
        .cover-meta-box {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 5px solid #0284c7;
            border-radius: 4px;
            padding: 12px 16px;
            margin-top: 85px;
        }
        .cover-meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        .cover-meta-table td {
            padding: 3.5px 6px;
            vertical-align: top;
        }
        .cover-meta-label {
            font-weight: bold;
            color: #334155;
            width: 25%;
        }
        .cover-footer-note {
            margin-top: 60px;
            text-align: center;
            font-size: 7.5pt;
            color: #94a3b8;
            letter-spacing: 0.3px;
        }

        /* ================= INNER PAGES STYLING ================= */
        .page-break {
            page-break-after: always;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.8px solid #0f172a;
            padding-bottom: 5px;
            margin-bottom: 9px;
        }
        .header-title {
            font-size: 9.2pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-sub {
            font-size: 7.5pt;
            color: #64748b;
        }
        .section-title {
            font-size: 9.2pt;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 1.2px solid #0284c7;
            padding-bottom: 1.5px;
            margin-top: 8px;
            margin-bottom: 4px;
            text-transform: uppercase;
        }
        .sub-title {
            font-size: 8.5pt;
            font-weight: bold;
            color: #1e3a8a;
            margin-top: 4px;
            margin-bottom: 1.5px;
        }
        .alert-box {
            padding: 5px 9px;
            margin-bottom: 5px;
            border-radius: 3px;
            font-size: 8pt;
        }
        .alert-success {
            background-color: #ecfdf5;
            border-left: 3.5px solid #10b981;
            color: #065f46;
        }
        .alert-warning {
            background-color: #fffbeb;
            border-left: 3.5px solid #f59e0b;
            color: #92400e;
        }
        .alert-danger {
            background-color: #fef2f2;
            border-left: 3.5px solid #ef4444;
            color: #991b1b;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3px;
            margin-bottom: 6px;
            font-size: 7.8pt;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 3px 5px;
            text-align: left;
            vertical-align: top;
        }
        table.data-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: bold;
        }
        table.data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 1.2px 4.5px;
            border-radius: 3px;
            font-size: 6.8pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-success { background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .badge-info { background-color: #e0f2fe; color: #075985; border: 1px solid #bae6fd; }
        .code-box {
            background-color: #0f172a;
            color: #f8fafc;
            padding: 4px 7px;
            border-radius: 3px;
            font-family: Courier, monospace;
            font-size: 7pt;
            line-height: 1.22;
            margin: 2.5px 0 4px 0;
            white-space: pre-wrap;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 10px;
        }
        .sign-line {
            width: 70%;
            margin: 36px auto 2px auto;
            border-bottom: 1.5px solid #0f172a;
        }
        ul, ol {
            margin: 1.5px 0 3px 0;
            padding-left: 15px;
        }
        li {
            margin-bottom: 1px;
        }
        p {
            margin: 1.5px 0 3px 0;
        }
    </style>
</head>
<body>

    <!-- ========================================================================= -->
    <!-- HALAMAN 1: COVER / SAMPUL DEPAN                                          -->
    <!-- ========================================================================= -->
    <div class="cover-page">
        <table class="cover-top-table">
            <tr>
HTML;

if ($logoBase64 !== '') {
    $html .= <<<HTML
                <td style="width: 75px; vertical-align: middle;">
                    <img src="{$logoBase64}" class="cover-logo" alt="Logo SHS">
                </td>
HTML;
}

$html .= <<<'HTML'
                <td style="vertical-align: middle; padding-left: 10px;">
                    <div class="cover-company">PT SANG HYANG SERI</div>
                    <div class="cover-dept">DIVISI TEKNOLOGI INFORMASI &amp; INFRASTRUKTUR</div>
                </td>
                <td style="vertical-align: middle; text-align: right;">
                    <span class="badge badge-info" style="font-size: 8pt; padding: 4px 8px;">DOKUMEN RESMI</span>
                </td>
            </tr>
        </table>

        <div class="cover-hero">
            <div class="cover-tag">LAPORAN RESMI AUDIT &amp; HARDENING KEAMANAN</div>
            <h1 class="cover-title">LAPORAN HASIL AUDIT DAN PENGUATAN KEAMANAN SISTEM SIPADI</h1>
            <div class="cover-divider"></div>
            <p class="cover-subtitle">
                Mitigasi Serangan Siber, Penutupan Celah Kebocoran Dokumen (Anti-IDOR), Sanitasi Stored XSS, Serta Pengerasan Arsitektur Web Server Nginx (Pilar 1 &ndash; 4)
            </p>
        </div>

        <div class="cover-meta-box">
            <table class="cover-meta-table">
                <tr>
                    <td class="cover-meta-label">Nomor Laporan</td>
                    <td>: RPT-SEC/SIPADI/2026/11-01</td>
                </tr>
                <tr>
                    <td class="cover-meta-label">Aplikasi Target</td>
                    <td>: SIPADI Enterprise (Laravel 12.x / PHP 8.2+ / MySQL 8.0)</td>
                </tr>
                <tr>
                    <td class="cover-meta-label">Tanggal Rilis</td>
                    <td>: 23 November 2026</td>
                </tr>
                <tr>
                    <td class="cover-meta-label">Klasifikasi Dokumen</td>
                    <td>: <strong>RAHASIA / INTERNAL TERBATAS</strong></td>
                </tr>
                <tr>
                    <td class="cover-meta-label">Penyusun &amp; Auditor</td>
                    <td>: Tim Pengembang &amp; Security Engineer SIPADI</td>
                </tr>
                <tr>
                    <td class="cover-meta-label">Status Kepatuhan</td>
                    <td>: <span class="badge badge-success" style="font-size: 8pt;">100% LULUS (33 Skenario Pengujian, Zero Schema Changes)</span></td>
                </tr>
            </table>
        </div>

        <div class="cover-footer-note">
            &copy; 2026 PT Sang Hyang Seri &bull; Seluruh Hak Cipta Dilindungi Undang-Undang &bull; Dokumen Rahasia Perusahaan
        </div>
    </div>

    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 2: RINGKASAN EKSEKUTIF, ROADMAP & PILAR 1 & 2                    -->
    <!-- ========================================================================= -->
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">SIPADI SECURITY HARDENING REPORT &bull; BAGIAN I</div>
                <div class="header-sub">PT Sang Hyang Seri &bull; Ref: RPT-SEC/SIPADI/2026/11-01</div>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <span class="badge badge-success">PILAR 1 &amp; 2 SELESAI</span>
            </td>
        </tr>
    </table>

    <div class="section-title">1. Ringkasan Eksekutif (Executive Summary)</div>
    <p>
        Audit dan penguatan keamanan siber (*security hardening*) telah dilaksanakan secara menyeluruh pada aplikasi persuratan digital <strong>SIPADI</strong> PT Sang Hyang Seri. Fokus penanganan meliputi 4 pilar keamanan utama: pertahanan autentikasi, mitigasi pembocoran lampiran dokumen (*Insecure Direct Object References / IDOR*), penutupan celah injeksi script (*Cross-Site Scripting / XSS*), dan pengerasan server web Nginx.
    </p>

    <div class="alert-box alert-success">
        <strong>Pencapaian Utama Hardening:</strong>
        <ul>
            <li><strong>Zero Database Schema Changes:</strong> Seluruh penguatan diterapkan murni pada layer logika aplikasi dan web server tanpa merusak skema tabel dan tanpa menjalankan migrasi database.</li>
            <li><strong>Evidence-Based Verification:</strong> <strong>33 skenario automated tests (143 assertions)</strong> lolos 100% tanpa ada kegagalan (*0 failure*).</li>
        </ul>
    </div>

    <div class="section-title">2. Matriks Roadmap 4 Pilar Keamanan SIPADI</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 14%;">Pilar</th>
                <th style="width: 25%;">Area Fokus</th>
                <th style="width: 46%;">Masalah Sebelum Hardening</th>
                <th style="width: 15%;">Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Pilar 1</strong></td>
                <td>Autentikasi &amp; Lockout</td>
                <td>Login gagal belum tercatat di log audit; Superadmin tidak memiliki UI buka kunci akun terblokir.</td>
                <td><span class="badge badge-success">Tuntas</span></td>
            </tr>
            <tr>
                <td><strong>Pilar 2</strong></td>
                <td>Anti-IDOR Dokumen</td>
                <td>Endpoint unduh ZIP lampiran Surat Tugas tidak memvalidasi otorisasi; celah variabel user di preview Surat Masuk.</td>
                <td><span class="badge badge-success">Tuntas</span></td>
            </tr>
            <tr>
                <td><strong>Pilar 3</strong></td>
                <td>Sanitasi XSS &amp; Form</td>
                <td>Editor TinyMCE Surat Tugas belum disanitasi; Draft Memorandum mengecualikan pembersihan XSS; catatan revisi belum dinormalisasi.</td>
                <td><span class="badge badge-success">Tuntas</span></td>
            </tr>
            <tr>
                <td><strong>Pilar 4</strong></td>
                <td>Nginx Storage Barrier</td>
                <td>Potensi eksekusi skrip backdoor di <code>/storage/</code>; potensi pembacaan file <code>.env</code>; ketiadaan HTTP security headers.</td>
                <td><span class="badge badge-success">Tuntas</span></td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">3. Pilar 1: Pertahanan Autentikasi &amp; Reset Kunci Akun</div>
    <div class="sub-title">A. Kerentanan yang Ditemukan</div>
    <p>
        Percobaan login gagal (*failed password attempt*) dan akun terkunci oleh <em>RateLimiter</em> tidak tercatat ke <code>tb_user_activity_log</code>. Superadmin tidak dapat mendeteksi pola serangan <em>brute-force</em> dan tidak memiliki kontrol antarmuka untuk membuka kunci akun staf yang terkunci selain menunggu waktu kadaluwarsa rate limiter.
    </p>
    <div class="sub-title">B. Solusi &amp; Tindakan Hardening</div>
    <ul>
        <li><strong>Audit Logging Login Gagal:</strong> Menambahkan pencatatan otomatis di <code>LoginRequest.php</code> dengan flag <code>is_success = false</code>, modul <code>Auth</code>, dan deskripsi detail IP serta user-agent.</li>
        <li><strong>Lockout Cache Tracking:</strong> Saat mencapai batas limit (5x gagal), sistem mencatat aksi <code>Login Terkunci</code> dan menyimpan metadata ke cache <code>sipadi_active_lockouts</code>.</li>
        <li><strong>Sinkronisasi Alarm Dashboard:</strong> Kartu alarm Superadmin menghitung kegagalan login riil hari berjalan.</li>
        <li><strong>Fitur Buka Kunci Instan:</strong> Menambahkan tabel peringatan akun terkunci dan tombol aksi <strong>[Buka Kunci]</strong> via <code>MonitoringLoginController::unlock()</code> dengan pencatatan audit log otomatis.</li>
    </ul>

    <div class="section-title">4. Pilar 2: Anti-IDOR &amp; Pencegahan Kebocoran Dokumen</div>
    <div class="sub-title">A. Celah Kritis yang Ditemukan (IDOR Gap)</div>
    <div class="alert-box alert-danger">
        <strong>Temuan Kritis Celah IDOR (Insecure Direct Object Reference):</strong><br>
        Endpoint <code>GET /surattugas/{id}/lampiran-zip</code> pada <code>SuratTugasController.php</code> sebelumnya hanya memanggil <code>SuratTugas::where('id_surat_tugas', $id)->firstOrFail()</code> tanpa memeriksa hak akses pengguna. Setiap user yang telah login dapat mengganti ID pada URL untuk mengunduh seluruh file lampiran rahasia Surat Tugas milik pihak lain.
    </div>
    <div class="sub-title">B. Solusi &amp; Tindakan Hardening</div>
    <ul>
        <li><strong>Single Source of Truth Otorisasi:</strong> Menambahkan method <code>SuratTugas::canBeViewedBy(Karyawan $user)</code> pada model dan <code>canViewSuratTugas()</code> pada controller.</li>
        <li><strong>Pembatasan Hak Akses Ketat:</strong> Akses hanya diberikan kepada: Superadmin, Pembuat/Konseptor, Pemeriksa, Penandatangan, Personil Ditugaskan, dan Sekretaris pejabat terkait. Pihak di luar aktor sah ditolak tegas dengan <strong>403 Forbidden</strong>.</li>
        <li><strong>Perbaikan Preview Surat Masuk:</strong> Menginisialisasi <code>$user = Auth::user()</code> dan validasi assignment aktif pada <code>SuratMasukController::previewSuratTugasLampiran</code>.</li>
    </ul>

    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 3: PILAR 3, PILAR 4 & REKAP TEST SUITE                           -->
    <!-- ========================================================================= -->
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">SIPADI SECURITY HARDENING REPORT &bull; BAGIAN II</div>
                <div class="header-sub">PT Sang Hyang Seri &bull; Ref: RPT-SEC/SIPADI/2026/11-01</div>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <span class="badge badge-success">PILAR 3 &amp; 4 SELESAI</span>
            </td>
        </tr>
    </table>

    <div class="section-title">5. Pilar 3: Sanitasi XSS &amp; Form Privilege Defense</div>
    <div class="sub-title">A. Kerentanan yang Ditemukan</div>
    <p>
        Editor teks kaya (TinyMCE) pada pembuatan dan pengeditan Surat Tugas menyimpan <code>isi_surat</code> mentah ke database tanpa penyaringan. Pada Memorandum, dokumen status <code>DRAFT</code> mengecualikan sanitasi XSS sehingga berpotensi menyimpan <em>Stored XSS</em>. Catatan revisi dan alasan pembatalan dokumen juga belum dinormalisasi dari teks manipulatif.
    </p>
    <div class="sub-title">B. Solusi &amp; Tindakan Hardening</div>
    <ul>
        <li><strong>Sanitasi TinyMCE Universal:</strong> Mengintegrasikan <code>MemoHtmlSanitizer::cleanSuratKeluar()</code> pada pembuatan dan update Surat Tugas. Seluruh tag berbahaya (<code>&lt;script&gt;</code>, <code>&lt;iframe&gt;</code>, <code>onerror</code>, <code>javascript:</code>) dinetralisir otomatis, sementara format sah (paragraf, tebal, tabel, list) dipertahankan utuh.</li>
        <li><strong>Sanitasi Penuh Draft Memorandum:</strong> Menghapus pengecualian draft pada <code>RekamMemorandumController</code> agar draft memorandum selalu bersih sejak pertama disimpan.</li>
        <li><strong>Sanitasi Catatan &amp; Alasan Pembatalan:</strong> Field <code>catatan</code> dan <code>alasan_batal</code> dinormalisasi via <code>cleanPlainText()</code> untuk membersihkan karakter manipulatif dan mojibake.</li>
        <li><strong>Proteksi Tampilan Blade:</strong> Seluruh output raw HTML <code>{!! !!}</code> pada tampilan Surat Tugas dan modal Surat Keluar diproteksi via <code>optimizeSuratKeluarForDisplay()</code>.</li>
        <li><strong>Form Privilege Defense:</strong> Seluruh status persetujuan divalidasi langsung di sisi server dan tidak dapat dipaksakan melalui payload POST/PUT form.</li>
    </ul>

    <div class="section-title">6. Pilar 4: Pengerasan Server Nginx &amp; Barrier Storage</div>
    <div class="sub-title">A. Risiko Tingkat Web Server &amp; Tindakan Mitigasi</div>
    <p>
        File lampiran disimpan di folder <code>storage/app/public</code> dan diakses via <code>/storage</code>. Tanpa pembatasan Nginx, jika ada skrip yang tersimpan di direktori upload, server dapat mengeksekusinya menjadi <em>Remote Code Execution (RCE)</em>. Ketiadaan security headers juga membuat browser rentan terhadap <em>Clickjacking</em> dan <em>MIME-sniffing</em>.
    </p>

    <div class="sub-title">B. Konfigurasi Pengerasan Nginx yang Diterapkan:</div>
    <div class="code-box"># 1. HTTP Security Headers (Proteksi Clickjacking, MIME-Sniffing & XSS)
add_header X-Frame-Options "SAMEORIGIN" always;
add_header X-Content-Type-Options "nosniff" always;
add_header X-XSS-Protection "1; mode=block" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;

# 2. Blokir Eksekusi Skrip di Direktori Storage Publik (Anti-RCE)
location ~* ^/storage/.*\.(?:php\d?|phtml|phar|sh|py|pl|cgi|asp|aspx)$ { deny all; return 404; }

# 3. Blokir Akses ke File Sensitif & Tersembunyi (Melindungi .env, .git, .htaccess)
location ~ /\.(?!well-known).* { deny all; return 404; }</div>
    <p style="font-size: 7.8pt; color: #475569;">
        Konfigurasi aktif di <code>nginx.conf</code> dan <code>docker/nginx-dev.conf</code>. Verifikasi via <code>curl -I</code> menghasilkan <strong>404 Not Found</strong> untuk <code>/storage/test.php</code> dan <code>/.env</code>.
    </p>

    <div class="section-title">7. Bukti Verifikasi Otomatis (Automated Test Suite)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 32%;">Test Suite (Feature Test)</th>
                <th style="width: 42%;">Cakupan Verifikasi Keamanan</th>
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

    <!-- ========================================================================= -->
    <!-- HALAMAN 4: KOMPARASI, PANDUAN DEPLOYMENT & PENGESAHAN                    -->
    <!-- ========================================================================= -->
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">SIPADI SECURITY HARDENING REPORT &bull; PENGESAHAN &amp; DEPLOYMENT</div>
                <div class="header-sub">PT Sang Hyang Seri &bull; Ref: RPT-SEC/SIPADI/2026/11-01</div>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <span class="badge badge-success">SIAP PRODUKSI</span>
            </td>
        </tr>
    </table>

    <div class="section-title">8. Matriks Rekapitulasi Komparasi Sebelum vs Sesudah Hardening</div>
    <table class="data-table">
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

    <div class="section-title">9. Panduan Deployment Produksi &amp; Pantangan Operasional</div>
    <p>
        Untuk menerapkan pembaruan keamanan ini ke server produksi PT Sang Hyang Seri secara aman dan konsisten, tim infrastruktur wajib mengikuti prosedur berikut:
    </p>
    <ol>
        <li><strong>Gunakan Paket Patch Ringan:</strong> Unggah file <code>SIPADI_Patch_YYYYMMDD.zip</code> ke server produksi dan ekstrak langsung ke direktori aplikasi (<code>/var/www/sipadi</code>).</li>
        <li><strong>Bersihkan Cache Aplikasi:</strong> Jalankan perintah pembersihan cache Laravel:
            <div class="code-box" style="margin: 2px 0;">php artisan view:clear &amp;&amp; php artisan route:clear &amp;&amp; php artisan config:clear</div>
        </li>
        <li><strong>Terapkan Konfigurasi Nginx:</strong> Salin blok keamanan dari <code>docs/CATATAN_HARDENING_STORAGE_NGINX.md</code> ke konfigurasi Nginx server produksi, uji validitasnya dengan <code>sudo nginx -t</code>, lalu jalankan <code>sudo systemctl reload nginx</code>.</li>
    </ol>

    <div class="alert-box alert-warning">
        <strong>PANTANGAN MUTLAK DI SERVER PRODUKSI:</strong>
        <ul>
            <li><strong>DILARANG menjalankan <code>php artisan migrate</code>:</strong> Seluruh perbaikan ini 100% Zero-Migration / Zero Schema Changes. Menjalankan migrate tidak diperlukan dan berisiko merusak integritas database eksisting.</li>
            <li><strong>DILARANG menjalankan <code>npm run build</code>:</strong> Seluruh aset CSS dan Javascript sudah siap pakai (*production-ready*).</li>
        </ul>
    </div>

    <div class="section-title">10. Lembar Verifikasi &amp; Pengesahan Teknis</div>
    <p style="font-size: 7.8pt; color: #475569; margin-bottom: 4px;">
        Laporan ini menyatakan bahwa seluruh pengujian keamanan telah berhasil diselesaikan dengan hasil memuaskan dan sistem dinyatakan aman serta siap untuk diterapkan di lingkungan produksi.
    </p>

    <table class="sign-table">
        <tr>
            <td>
                <div>Disusun &amp; Diuji Oleh:</div>
                <div style="font-weight: bold; color: #0f172a; margin-top: 2px;">Tim Pengembang &amp; Security Engineer SIPADI</div>
                <div class="sign-line"></div>
                <div style="font-weight: bold;">Senior Full-Stack Engineer</div>
                <div style="font-size: 7.5pt; color: #64748b;">Tanggal: 23 November 2026</div>
            </td>
            <td>
                <div>Mengetahui &amp; Disetujui Oleh:</div>
                <div style="font-weight: bold; color: #0f172a; margin-top: 2px;">IT Lead &amp; System Administrator</div>
                <div class="sign-line"></div>
                <div style="font-weight: bold;">Super Admin / IT Infrastructure</div>
                <div style="font-size: 7.5pt; color: #64748b;">PT Sang Hyang Seri</div>
            </td>
        </tr>
    </table>

</body>
</html>
HTML;

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Running footer & page numbering via Dompdf Canvas script (suppressed on page 1 Cover)
$canvas = $dompdf->getCanvas();
$canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
    if ($pageNumber > 1) {
        $font = $fontMetrics->get_font("Helvetica", "normal");
        
        // Running header separator or footer separator
        // Footer divider line
        $canvas->line(37, 810, 558, 810, [0.8, 0.83, 0.88], 0.5);
        
        // Left text: document title
        $canvas->text(37, 816, "SIPADI Security Hardening Report • PT Sang Hyang Seri", $font, 7.2, [0.45, 0.5, 0.58]);
        
        // Right text: page number
        $pageText = "Halaman " . $pageNumber . " dari " . $pageCount;
        $canvas->text(485, 816, $pageText, $font, 7.2, [0.45, 0.5, 0.58]);
    }
});

$outputPath = __DIR__ . '/../docs/LAPORAN_AUDIT_DAN_PENGUATAN_KEAMANAN_SIPADI.pdf';
file_put_contents($outputPath, $dompdf->output());

echo "PDF_SUCCESS: " . realpath($outputPath) . " (" . round(filesize($outputPath) / 1024, 2) . " KB)\n";
