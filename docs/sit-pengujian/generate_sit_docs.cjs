const fs = require('fs');
const path = require('path');
const { exec } = require('child_process');
const {
    Document,
    Packer,
    Paragraph,
    TextRun,
    Table,
    TableRow,
    TableCell,
    WidthType,
    AlignmentType,
    BorderStyle,
    VerticalAlign,
    ImageRun
} = require('docx');

const baseDir = 'E:/Local/SIPADI/docs/sit-pengujian';
const logoPath = 'E:/Local/SIPADI/public/images/logo_shs_transparent.png';
const docxPath = path.join(baseDir, 'FRM-SIT-001_SIPADI_Sistem_Integration_Test.docx');
const htmlPath = path.join(baseDir, 'FRM-SIT-001_SIPADI_Sistem_Integration_Test.html');
const pdfPath = path.join(baseDir, 'FRM-SIT-001_SIPADI_Sistem_Integration_Test.pdf');

// Read logo as base64 for HTML and buffer for Word
const logoBuffer = fs.readFileSync(logoPath);
const logoBase64 = `data:image/png;base64,${logoBuffer.toString('base64')}`;

// DATA SKENARIO PENGUJIAN OTENTIK SISTEM SIPADI (SESUAI MENU & ALUR ASLI SIPADI)
const testScenarios = [
    {
        category: 'a. Akun, Hak Akses & Assignment Jabatan',
        cases: [
            {
                no: '1',
                testCase: 'Login Pengguna (Karyawan / Pimpinan / Admin)',
                desc: 'Pengguna login aplikasi menggunakan NIK / username dan password terdaftar',
                expected: '- Dapat login dan diarahkan ke Dashboard\n- Sistem memuat assignment jabatan aktif pengguna',
                result: 'Berhasil'
            },
            {
                no: '2',
                testCase: 'Pindah Jabatan Aktif (Switch Active Role)',
                desc: 'Memilih dan mengganti sesi jabatan aktif bagi pengguna yang memiliki multi-assignment (Definitif / Plh / Plt)',
                expected: '- Sesi active_role dan unit kerja berganti instan\n- Tampilan menu, data kotak masuk, dan hak persetujuan menyesuaikan jabatan terpilih',
                result: 'Berhasil'
            },
            {
                no: '3',
                testCase: 'Pembatasan Akses Rekam Level Bod-4',
                desc: 'Pengguna dengan level Bod-4 mencoba mengakses menu Rekam',
                expected: '- Menu Rekam nonaktif (disabled) dan muncul keterangan pembatasan wewenang sesuai aturan SIPADI',
                result: 'Berhasil'
            }
        ]
    },
    {
        category: 'b. Modul Rekam (Surat Keluar, Memorandum, Surat Tugas)',
        cases: [
            {
                no: '1',
                testCase: 'Rekam Surat Keluar (Internal & Eksternal)',
                desc: 'Konseptor mengisi perihal, sifat agenda, klasifikasi arsip, tujuan Kepada, tembusan, isi surat, dan lampiran',
                expected: '- Draf Surat Keluar tersimpan dan otomatis masuk ke menu Kotak Proses > Surat Keluar > Draft',
                result: 'Berhasil'
            },
            {
                no: '2',
                testCase: 'Format Tembusan Surat HANYA Jabatan',
                desc: 'Memilih tembusan internal jabatan struktural pada form rekam surat keluar',
                expected: '- Tembusan hanya mencantumkan nama Jabatan (tanpa nama karyawan) baik pada pratinjau web maupun cetak PDF',
                result: 'Berhasil'
            },
            {
                no: '3',
                testCase: 'Atur Urutan Penerima (Modal Urutan Manual)',
                desc: 'Konseptor mengatur urutan manual pada Modal Urutan Tujuan / Tembusan menggunakan tombol panah atas/bawah',
                expected: '- Urutan sequence tersimpan sinkron\n- Cetak PDF mencetak nomor urut sesuai susunan konseptor',
                result: 'Berhasil'
            },
            {
                no: '4',
                testCase: 'Rekam Memorandum',
                desc: 'Konseptor merekam memorandum dengan memilih tujuan memo, tembusan memo, pemeriksa, penandatangan, isi memo, dan upload lampiran',
                expected: '- Draf Memorandum tersimpan dan masuk ke Kotak Proses > Memorandum > Draft',
                result: 'Berhasil'
            },
            {
                no: '5',
                testCase: 'Rekam Surat Tugas',
                desc: 'Konseptor merekam surat tugas dinas pegawai dengan mengisi dasar tugas, personel yang ditugaskan, dan pejabat penandatangan',
                expected: '- Draf Surat Tugas tersimpan dan masuk ke Kotak Proses > Surat Tugas > Draft',
                result: 'Berhasil'
            }
        ]
    },
    {
        category: 'c. Modul Kotak Proses (Draft, Persetujuan, Finalisasi, Status)',
        cases: [
            {
                no: '1',
                testCase: 'Pengajuan Draf dari Menu Draft',
                desc: 'Konseptor membuka draf di Kotak Proses > Draft dan menekan tombol Kirim Persetujuan',
                expected: '- Dokumen berpindah dari menu Draft konseptor ke menu Persetujuan pada akun Pemeriksa Pertama',
                result: 'Berhasil'
            },
            {
                no: '2',
                testCase: 'Pemeriksaan di Menu Persetujuan (Pemeriksa)',
                desc: 'Pemeriksa meninjau dokumen di menu Persetujuan, memberi catatan koreksi, lalu klik Setujui atau Kembalikan (Revisi)',
                expected: '- Jika disetujui: lanjut ke pemeriksa berikutnya / ke menu Finalisasi\n- Jika dikembalikan: dokumen masuk ke tab Revisi konseptor beserta catatan',
                result: 'Berhasil'
            },
            {
                no: '3',
                testCase: 'Penandatanganan di Menu Finalisasi (Signer TTE)',
                desc: 'Pejabat penandatangan membuka dokumen di menu Finalisasi dan menekan tombol Setujui & TTE',
                expected: '- Validasi status aktif penandatangan\n- Nomor surat / memo definitif terbit otomatis dan QR Code TTE aktif terpasang',
                result: 'Berhasil'
            },
            {
                no: '4',
                testCase: 'Tab Status & Cetak PDF Dokumen Sah',
                desc: 'Membuka dokumen yang telah selesai di tab Status dan mengklik tombol Cetak PDF',
                expected: '- Berkas PDF terunduh rapi lengkap dengan kop surat resmi, nomor surat, QR Code TTE, dan urutan penerima yang benar',
                result: 'Berhasil'
            }
        ]
    },
    {
        category: 'd. Modul Surat & Memorandum (Masuk, Keluar, Disposisi, Tembusan)',
        cases: [
            {
                no: '1',
                testCase: 'Distribusi ke Menu Surat Masuk & Memorandum Masuk',
                desc: 'Sistem mendistribusikan surat/memo yang telah sah diterbitkan kepada seluruh penerima tujuan',
                expected: '- Dokumen otomatis muncul di menu Surat Masuk / Memorandum Masuk akun penerima dengan badge belum dibaca',
                result: 'Berhasil'
            },
            {
                no: '2',
                testCase: 'Penerimaan di Tembusan Surat & Tembusan Memorandum',
                desc: 'Penerima tembusan membuka menu Tembusan Surat Masuk / Tembusan Memorandum',
                expected: '- Dokumen tampil sebagai tembusan informasi (hak akses Read-Only) dan dapat dipratinjau atau diunduh',
                result: 'Berhasil'
            },
            {
                no: '3',
                testCase: 'Pembuatan Disposisi ke Bawahan',
                desc: 'Penerima surat/memo menekan tombol Disposisi, memilih pejabat bawahan, tingkat urgensi, dan instruksi arahan',
                expected: '- Disposisi tercatat di menu Disposisi Keluar pengirim dan muncul di menu Disposisi Masuk akun bawahan',
                result: 'Berhasil'
            },
            {
                no: '4',
                testCase: 'Tindak Lanjut & Selesai Disposisi',
                desc: 'Bawahan pelaksana menginput catatan hasil kerja pada form tindak lanjut dan menyelesaikan disposisi',
                expected: '- Status disposisi terupdate menjadi Selesai dan atasan dapat melihat riwayat penyelesaian tugas',
                result: 'Berhasil'
            }
        ]
    },
    {
        category: 'e. Modul ARSIP SIPADI',
        cases: [
            {
                no: '1',
                testCase: 'Pencarian di Menu Arsip SIPADI',
                desc: 'Melakukan pencarian dokumen berdasarkan kata kunci nomor surat/memo, perihal, atau tanggal',
                expected: '- Daftar arsip yang sesuai tampil cepat dan informasi dokumen dapat dilihat lengkap',
                result: 'Berhasil'
            },
            {
                no: '2',
                testCase: 'Filter Hak Akses Arsip (Unit Kerja vs Korporat)',
                desc: 'Pembatasan visibilitas arsip antara staf unit kerja dengan Direksi / Corporate Secretary / Admin',
                expected: '- Staf hanya dapat melihat arsip terkait unitnya\n- Pimpinan korporat dapat menelusuri seluruh repositori arsip perusahaan',
                result: 'Berhasil'
            },
            {
                no: '3',
                testCase: 'Preservasi Dokumen Lama (Data Historis)',
                desc: 'Membuka dan mencetak arsip dokumen yang dibuat sebelum era modern SSOT',
                expected: '- Dokumen lama tetap dapat dibuka dan dicetak secara utuh tanpa error sistem via Fallback Adapter',
                result: 'Berhasil'
            }
        ]
    },
    {
        category: 'f. Modul Batal (Batal Surat Keluar & Batal Memorandum)',
        cases: [
            {
                no: '1',
                testCase: 'Pembatalan di Menu Batal > Surat Keluar',
                desc: 'Pengguna berwenang membatalkan surat keluar yang telah terbit sah dengan mengisi alasan pembatalan',
                expected: '- Status surat berubah BATAL\n- Dokumen ditarik dari kotak masuk penerima\n- Berkas fisik PDF otomatis berstempel watermark DIBATALKAN',
                result: 'Berhasil'
            },
            {
                no: '2',
                testCase: 'Pembatalan di Menu Batal > Memorandum',
                desc: 'Pengguna berwenang membatalkan memorandum yang telah terbit sah dengan mengisi alasan pembatalan',
                expected: '- Status memorandum berubah BATAL\n- Seluruh tiket rantai disposisi terkait otomatis dibekukan\n- Log pembatalan tercatat permanen di riwayat',
                result: 'Berhasil'
            }
        ]
    },
    {
        category: 'g. Kelola Data Master & Kuota Backdate',
        cases: [
            {
                no: '1',
                testCase: 'Kelola Assignment Jabatan Karyawan',
                desc: 'Admin mengatur penugasan karyawan pada jabatan definitif / Plh / Plt di menu Pengaturan > Kelola Data Master',
                expected: '- Data assignment tersimpan dan langsung berlaku pada profil dan tanda tangan pengguna',
                result: 'Berhasil'
            },
            {
                no: '2',
                testCase: 'Penggunaan Kuota Backdate (Surat Keluar & Memo)',
                desc: 'PIC Backdate memilih kuota nomor reservasi tanggal lampau saat melakukan perekaman surat / memo',
                expected: '- Nomor reservasi terpakai sesuai kuota dan tercatat di menu Kuota Backdate > History',
                result: 'Berhasil'
            }
        ]
    }
];

const kriteriaData = [
    { no: '1', kriteria: 'Akun, Hak Akses & Assignment Jabatan', metrik: 'prosentase', target: '100 %', hasil: 'Berhasil' },
    { no: '2', kriteria: 'Modul Rekam (Surat Keluar, Memo, Surat Tugas)', metrik: 'prosentase', target: '100 %', hasil: 'Berhasil' },
    { no: '3', kriteria: 'Modul Kotak Proses (Draft, Persetujuan, Finalisasi, Status)', metrik: 'prosentase', target: '100 %', hasil: 'Berhasil' },
    { no: '4', kriteria: 'Modul Surat & Memorandum (Masuk, Keluar, Disposisi)', metrik: 'prosentase', target: '100 %', hasil: 'Berhasil' },
    { no: '5', kriteria: 'Modul ARSIP SIPADI & Data Historis', metrik: 'prosentase', target: '100 %', hasil: 'Berhasil' },
    { no: '6', kriteria: 'Modul Batal (Surat Keluar & Memorandum)', metrik: 'prosentase', target: '100 %', hasil: 'Berhasil' },
    { no: '7', kriteria: 'Kelola Data Master & Kuota Backdate', metrik: 'prosentase', target: '100 %', hasil: 'Berhasil' }
];

console.log('Generating FRM-SIT-001 with authentic SIPADI terminology...');

// ==========================================
// 1. GENERATE HTML (PIXEL PERFECT 1:1 TEMPLATE)
// ==========================================
function generateHTML() {
    let rowsHtml = '';
    testScenarios.forEach(group => {
        rowsHtml += `
            <tr class="category-row">
                <td colspan="5"><strong>${group.category}</strong></td>
            </tr>
        `;
        group.cases.forEach(c => {
            const expFormatted = c.expected.replace(/\n/g, '<br/>');
            rowsHtml += `
                <tr>
                    <td class="text-center">${c.no}</td>
                    <td>${c.testCase}</td>
                    <td>${c.desc}</td>
                    <td>${expFormatted}</td>
                    <td class="text-center font-bold text-success">${c.result}</td>
                </tr>
            `;
        });
    });

    let kriteriaHtml = '';
    kriteriaData.forEach(k => {
        kriteriaHtml += `
            <tr>
                <td class="text-center">${k.no}</td>
                <td>${k.kriteria}</td>
                <td class="text-center">${k.metrik}</td>
                <td class="text-center">${k.target}</td>
                <td class="text-center font-bold text-success">${k.hasil}</td>
            </tr>
        `;
    });

    return `
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>FRM-SIT-001 - Sistem Integration Test (SIT) SIPADI</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 12mm 15mm 12mm;
            @bottom-right {
                content: counter(page);
                font-family: Arial, sans-serif;
                font-size: 8pt;
            }
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            line-height: 1.35;
            color: #000000;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }

        /* OUTER CONTAINER BORDER */
        .page-box {
            border: 1.5px solid #000000;
            margin-bottom: 20px;
        }

        /* HEADER TABLE */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1.5px solid #000000;
        }
        .header-table td {
            padding: 8px 12px;
            vertical-align: middle;
        }
        .header-logo-cell {
            width: 25%;
            border-right: 1.5px solid #000000;
        }
        .header-logo-cell img {
            max-width: 140px;
            height: auto;
            display: block;
        }
        .header-title-cell {
            width: 55%;
            text-align: center;
        }
        .header-title {
            font-size: 11pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.5px;
        }
        .header-doc-no {
            font-size: 9pt;
            margin-top: 4px;
        }
        .header-code-cell {
            width: 20%;
            text-align: right;
            vertical-align: top !important;
            font-size: 9pt;
            font-weight: bold;
            padding-right: 14px !important;
        }

        /* SECTION HEADER BARS */
        .section-bar {
            background-color: #f2f2f2;
            border-top: 1.5px solid #000000;
            border-bottom: 1.5px solid #000000;
            font-weight: bold;
            font-size: 9pt;
            padding: 4px 8px;
        }
        .section-bar-first {
            border-top: none;
        }

        /* DETAIL PROYEK TABLE */
        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }
        .detail-table td {
            width: 50%;
            padding: 5px 8px;
            vertical-align: top;
            border-right: 1px solid #000000;
            border-bottom: 1px solid #000000;
            font-size: 8.5pt;
        }
        .detail-table td:last-child {
            border-right: none;
        }
        .detail-table tr:last-child td {
            border-bottom: none;
        }

        /* CONTENT PADDING BOX */
        .content-box {
            padding: 6px 10px;
            font-size: 8.5pt;
        }
        .content-box p {
            margin: 2px 0;
        }

        /* GENERAL DATA TABLES */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        .data-table th {
            background-color: #ffffff;
            border: 1px solid #000000;
            padding: 5px 6px;
            font-weight: bold;
            text-align: center;
        }
        .data-table td {
            border: 1px solid #000000;
            padding: 4.5px 6px;
            vertical-align: top;
        }
        .data-table .category-row td {
            background-color: #ffffff;
            font-weight: bold;
            font-style: italic;
            padding: 5px 8px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .text-success { color: #000000; }

        /* SIGNATURE & ACTION PLAN */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sig-table th {
            border: 1px solid #000000;
            padding: 5px;
            background: #ffffff;
            font-weight: bold;
            text-align: center;
        }
        .sig-table td {
            border: 1px solid #000000;
            padding: 6px;
            height: 38px;
            vertical-align: middle;
        }

        .action-plan-box {
            min-height: 80px;
            padding: 8px 12px;
            font-size: 8.5pt;
        }
        .action-plan-box ol {
            margin: 2px 0 2px 18px;
            padding: 0;
        }
        .action-plan-box li {
            margin-bottom: 3px;
        }
    </style>
</head>
<body>

    <div class="page-box">
        <!-- HEADER -->
        <table class="header-table">
            <tr>
                <td class="header-logo-cell">
                    <img src="${logoBase64}" alt="Sang Hyang Seri member of ID FOOD" />
                </td>
                <td class="header-title-cell">
                    <div class="header-title">Sistem Integration Test ( SIT )</div>
                    <div class="header-doc-no">No : </div>
                </td>
                <td class="header-code-cell">
                    FRM-SIT-001
                </td>
            </tr>
        </table>

        <!-- 1. DETAIL PROYEK -->
        <div class="section-bar section-bar-first">1. Detail Proyek</div>
        <table class="detail-table">
            <tr>
                <td><strong>a. Nama</strong> : Aplikasi SIPADI (Sistem Informasi Persuratan & Disposisi)</td>
                <td><strong>c. Deskripsi</strong> : Pengujian integrasi modul Rekam (Surat Keluar, Memorandum, Surat Tugas), Kotak Proses (Draft, Persetujuan, Finalisasi, Status), alur Surat & Memorandum (Masuk, Keluar, Disposisi, Tembusan), Arsip SIPADI, dan Menu Batal berbasis Assignment Jabatan.</td>
            </tr>
            <tr>
                <td><strong>b. Tanggal Pengujian</strong> : 18 November 2026</td>
                <td><strong>d. url</strong> : https://sipadi.ptsanghyangseri.co.id/</td>
            </tr>
        </table>

        <!-- 2. RUANG LINGKUP TESTING -->
        <div class="section-bar">2. Ruang Lingkup Testing</div>
        <div class="content-box">
            <p>a ) Integrasi Antar-Modul (Modul Rekam, Kotak Proses, Surat, Memorandum, Disposisi, Batal, dan Arsip SIPADI)</p>
            <p>b) Integrasi Antar-Sistem (Assignment Jabatan, Penomoran Otomatis, QR Code TTE, Generator Cetak PDF, dan Kuota Backdate)</p>
        </div>

        <!-- 3. LINGKUNGAN PENGUJIAN -->
        <div class="section-bar">3. Lingkungan Pengujian</div>
        <div class="content-box">
            <p><strong>Server Production</strong></p>
            <table style="width: 100%; border: none; font-size: 8.5pt;">
                <tr>
                    <td style="width: 50%; padding: 1px 0;">a) Docker</td>
                    <td style="width: 50%; padding: 1px 0;">c) PHP 8.3</td>
                </tr>
                <tr>
                    <td style="width: 50%; padding: 1px 0;">b) Laravel 12</td>
                    <td style="width: 50%; padding: 1px 0;">d) MySQL</td>
                </tr>
            </table>
        </div>

        <!-- 4. SKENARIO DAN HASIL PENGUJIAN -->
        <div class="section-bar">4. Skenario dan Hasil Pengujian</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 32%;">Test Case</th>
                    <th style="width: 28%;">Deskripsi</th>
                    <th style="width: 25%;">Hasil Diharapkan</th>
                    <th style="width: 10%;">Berhasil / Gagal</th>
                </tr>
            </thead>
            <tbody>
                ${rowsHtml}
            </tbody>
        </table>

        <!-- 5. KRITERIA PENGUJIAN -->
        <div class="section-bar" style="margin-top: 10px;">5. Kriteria Pengujian</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 44%;">Kriteria Keberhasilan</th>
                    <th style="width: 20%;">Metrik Pengukuran</th>
                    <th style="width: 15%;">Target</th>
                    <th style="width: 15%;">Berhasil / Gagal</th>
                </tr>
            </thead>
            <tbody>
                ${kriteriaHtml}
            </tbody>
        </table>

        <!-- 6. PENGUJI -->
        <div class="section-bar" style="margin-top: 10px;">6. Penguji</div>
        <table class="sig-table">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 40%;">Nama</th>
                    <th style="width: 34%;">Jabatan</th>
                    <th style="width: 20%;">Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">1</td>
                    <td>Dadan Muchammad Aldan</td>
                    <td>Staff IT Support</td>
                    <td></td>
                </tr>
                <tr>
                    <td class="text-center">2</td>
                    <td>Aditya Syahrial Effendi</td>
                    <td>Staff IT Aplikasi</td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <!-- 7. PENDAMPING -->
        <div class="section-bar" style="margin-top: 10px;">7. Pendamping</div>
        <table class="sig-table">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 40%;">Nama</th>
                    <th style="width: 34%;">Jabatan</th>
                    <th style="width: 20%;">Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">1</td>
                    <td>Isma Rezza Indrata, S.E.</td>
                    <td>VP Asset & Information Technology</td>
                    <td></td>
                </tr>
                <tr>
                    <td class="text-center">2</td>
                    <td>Alvia Nur Prasetyo</td>
                    <td>AVP Information Technology</td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <!-- 7. RENCANA TINDAK LANJUT (SESUAI PENOMORAN TEMPLATE ASLI) -->
        <div class="section-bar" style="margin-top: 10px;">7. Rencana Tindak Lanjut</div>
        <div class="action-plan-box">
            <ol>
                <li>Pemantauan harian terhadap antrean Kotak Proses dan kelancaran penerbitan QR Code TTE pada server produksi.</li>
                <li>Backup database otomatis terjadwal untuk menjamin keamanan arsip Surat, Memorandum, dan Surat Tugas.</li>
                <li>Sosialisasi penggunaan Assignment Jabatan (Plh/Plt) dan format tembusan jabatan kepada seluruh konseptor unit kerja.</li>
                <li>Pemeliharaan berkala kapasitas penyimpanan berkas lampiran dan file PDF cetak surat/memo di server.</li>
            </ol>
        </div>
    </div>

</body>
</html>
    `;
}

const htmlContent = generateHTML();
fs.writeFileSync(htmlPath, htmlContent, 'utf8');
console.log(`Updated HTML saved to: ${htmlPath}`);

// ==========================================
// 2. GENERATE PDF VIA EDGE HEADLESS
// ==========================================
console.log('Generating updated PDF via Microsoft Edge...');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfPath}" --print-to-pdf-no-header file:///${htmlPath.replace(/\\/g, '/')}`;

exec(edgeCmd, (err) => {
    if (err) {
        console.error('Error generating PDF:', err);
    } else {
        const stats = fs.statSync(pdfPath);
        console.log(`Updated PDF successfully generated: ${pdfPath} (${stats.size} bytes)`);
    }

    // Now generate Word DOCX
    generateWordDoc();
});

// ==========================================
// 3. GENERATE NATIVE MICROSOFT WORD (.DOCX)
// ==========================================
function generateWordDoc() {
    console.log('Generating updated DOCX Word file...');

    const tableBorders = {
        top: { style: BorderStyle.SINGLE, size: 6, color: "000000" },
        bottom: { style: BorderStyle.SINGLE, size: 6, color: "000000" },
        left: { style: BorderStyle.SINGLE, size: 6, color: "000000" },
        right: { style: BorderStyle.SINGLE, size: 6, color: "000000" }
    };

    // Header Table
    const headerTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: [
            new TableRow({
                children: [
                    new TableCell({
                        width: { size: 25, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        children: [
                            new Paragraph({
                                children: [
                                    new ImageRun({
                                        data: logoBuffer,
                                        transformation: { width: 140, height: 42 }
                                    })
                                ]
                            })
                        ]
                    }),
                    new TableCell({
                        width: { size: 55, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        verticalAlign: VerticalAlign.CENTER,
                        children: [
                            new Paragraph({
                                alignment: AlignmentType.CENTER,
                                children: [
                                    new TextRun({ text: "Sistem Integration Test ( SIT )", bold: true, underline: {}, size: 24 })
                                ]
                            }),
                            new Paragraph({
                                alignment: AlignmentType.CENTER,
                                children: [
                                    new TextRun({ text: "No : ", size: 18 })
                                ]
                            })
                        ]
                    }),
                    new TableCell({
                        width: { size: 20, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        verticalAlign: VerticalAlign.TOP,
                        children: [
                            new Paragraph({
                                alignment: AlignmentType.RIGHT,
                                children: [
                                    new TextRun({ text: "FRM-SIT-001", bold: true, size: 18 })
                                ]
                            })
                        ]
                    })
                ]
            })
        ]
    });

    // Helper for Section Bar Table
    function makeSectionBar(text) {
        return new Table({
            width: { size: 100, type: WidthType.PERCENTAGE },
            rows: [
                new TableRow({
                    children: [
                        new TableCell({
                            width: { size: 100, type: WidthType.PERCENTAGE },
                            borders: tableBorders,
                            shading: { fill: "F2F2F2" },
                            children: [
                                new Paragraph({
                                    children: [
                                        new TextRun({ text: text, bold: true, size: 19 })
                                    ]
                                })
                            ]
                        })
                    ]
                })
            ]
        });
    }

    // Detail Proyek Table
    const detailTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: [
            new TableRow({
                children: [
                    new TableCell({
                        width: { size: 50, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        children: [
                            new Paragraph({
                                children: [
                                    new TextRun({ text: "a. Nama : ", bold: true, size: 17 }),
                                    new TextRun({ text: "Aplikasi SIPADI (Sistem Informasi Persuratan & Disposisi)", size: 17 })
                                ]
                            })
                        ]
                    }),
                    new TableCell({
                        width: { size: 50, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        children: [
                            new Paragraph({
                                children: [
                                    new TextRun({ text: "c. Deskripsi : ", bold: true, size: 17 }),
                                    new TextRun({ text: "Pengujian integrasi modul Rekam (Surat Keluar, Memorandum, Surat Tugas), Kotak Proses (Draft, Persetujuan, Finalisasi, Status), alur Surat & Memorandum (Masuk, Keluar, Disposisi, Tembusan), Arsip SIPADI, dan Menu Batal berbasis Assignment Jabatan.", size: 17 })
                                ]
                            })
                        ]
                    })
                ]
            }),
            new TableRow({
                children: [
                    new TableCell({
                        width: { size: 50, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        children: [
                            new Paragraph({
                                children: [
                                    new TextRun({ text: "b. Tanggal Pengujian : ", bold: true, size: 17 }),
                                    new TextRun({ text: "18 November 2026", size: 17 })
                                ]
                            })
                        ]
                    }),
                    new TableCell({
                        width: { size: 50, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        children: [
                            new Paragraph({
                                children: [
                                    new TextRun({ text: "d. url : ", bold: true, size: 17 }),
                                    new TextRun({ text: "https://sipadi.ptsanghyangseri.co.id/", size: 17 })
                                ]
                            })
                        ]
                    })
                ]
            })
        ]
    });

    // Ruang Lingkup Table
    const scopeTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: [
            new TableRow({
                children: [
                    new TableCell({
                        width: { size: 100, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        children: [
                            new Paragraph({ children: [new TextRun({ text: "a ) Integrasi Antar-Modul (Modul Rekam, Kotak Proses, Surat, Memorandum, Disposisi, Batal, dan Arsip SIPADI)", size: 17 })] }),
                            new Paragraph({ children: [new TextRun({ text: "b) Integrasi Antar-Sistem (Assignment Jabatan, Penomoran Otomatis, QR Code TTE, Generator Cetak PDF, dan Kuota Backdate)", size: 17 })] })
                        ]
                    })
                ]
            })
        ]
    });

    // Lingkungan Pengujian Table
    const envTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: [
            new TableRow({
                children: [
                    new TableCell({
                        width: { size: 100, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        children: [
                            new Paragraph({ children: [new TextRun({ text: "Server Production", bold: true, size: 17 })] }),
                            new Paragraph({ children: [new TextRun({ text: "a) Docker                                    c) PHP 8.3", size: 17 })] }),
                            new Paragraph({ children: [new TextRun({ text: "b) Laravel 12                                d) MySQL", size: 17 })] })
                        ]
                    })
                ]
            })
        ]
    });

    // Skenario & Hasil Pengujian Table
    const scenarioRows = [
        new TableRow({
            children: [
                new TableCell({ width: { size: 5, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "No", bold: true, size: 16 })] })] }),
                new TableCell({ width: { size: 32, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Test Case", bold: true, size: 16 })] })] }),
                new TableCell({ width: { size: 28, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Deskripsi", bold: true, size: 16 })] })] }),
                new TableCell({ width: { size: 25, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Hasil Diharapkan", bold: true, size: 16 })] })] }),
                new TableCell({ width: { size: 10, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Berhasil / Gagal", bold: true, size: 16 })] })] })
            ]
        })
    ];

    testScenarios.forEach(group => {
        scenarioRows.push(new TableRow({
            children: [
                new TableCell({
                    columnSpan: 5,
                    borders: tableBorders,
                    children: [new Paragraph({ children: [new TextRun({ text: group.category, bold: true, italics: true, size: 16 })] })]
                })
            ]
        }));
        group.cases.forEach(c => {
            const expParas = c.expected.split('\n').map(p => new Paragraph({ children: [new TextRun({ text: p, size: 15 })] }));
            scenarioRows.push(new TableRow({
                children: [
                    new TableCell({ width: { size: 5, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: c.no, size: 15 })] })] }),
                    new TableCell({ width: { size: 32, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: c.testCase, size: 15 })] })] }),
                    new TableCell({ width: { size: 28, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: c.desc, size: 15 })] })] }),
                    new TableCell({ width: { size: 25, type: WidthType.PERCENTAGE }, borders: tableBorders, children: expParas }),
                    new TableCell({ width: { size: 10, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: c.result, bold: true, size: 15 })] })] })
                ]
            }));
        });
    });

    const scenarioTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: scenarioRows
    });

    // Kriteria Pengujian Table
    const kriteriaRows = [
        new TableRow({
            children: [
                new TableCell({ width: { size: 6, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "No", bold: true, size: 16 })] })] }),
                new TableCell({ width: { size: 44, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Kriteria Keberhasilan", bold: true, size: 16 })] })] }),
                new TableCell({ width: { size: 20, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Metrik Pengukuran", bold: true, size: 16 })] })] }),
                new TableCell({ width: { size: 15, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Target", bold: true, size: 16 })] })] }),
                new TableCell({ width: { size: 15, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Berhasil / Gagal", bold: true, size: 16 })] })] })
            ]
        })
    ];

    kriteriaData.forEach(k => {
        kriteriaRows.push(new TableRow({
            children: [
                new TableCell({ width: { size: 6, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: k.no, size: 15 })] })] }),
                new TableCell({ width: { size: 44, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: k.kriteria, size: 15 })] })] }),
                new TableCell({ width: { size: 20, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: k.metrik, size: 15 })] })] }),
                new TableCell({ width: { size: 15, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: k.target, size: 15 })] })] }),
                new TableCell({ width: { size: 15, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: k.hasil, bold: true, size: 15 })] })] })
            ]
        }));
    });

    const kriteriaTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: kriteriaRows
    });

    // Penguji Table
    const pengujiTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: [
            new TableRow({
                children: [
                    new TableCell({ width: { size: 6, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "No", bold: true, size: 16 })] })] }),
                    new TableCell({ width: { size: 40, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Nama", bold: true, size: 16 })] })] }),
                    new TableCell({ width: { size: 34, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Jabatan", bold: true, size: 16 })] })] }),
                    new TableCell({ width: { size: 20, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Tanda Tangan", bold: true, size: 16 })] })] })
                ]
            }),
            new TableRow({
                children: [
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "1", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: "Dadan Muchammad Aldan", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: "Staff IT Support", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({})] })
                ]
            }),
            new TableRow({
                children: [
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "2", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: "Aditya Syahrial Effendi", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: "Staff IT Aplikasi", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({})] })
                ]
            })
        ]
    });

    // Pendamping Table
    const pendampingTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: [
            new TableRow({
                children: [
                    new TableCell({ width: { size: 6, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "No", bold: true, size: 16 })] })] }),
                    new TableCell({ width: { size: 40, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Nama", bold: true, size: 16 })] })] }),
                    new TableCell({ width: { size: 34, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Jabatan", bold: true, size: 16 })] })] }),
                    new TableCell({ width: { size: 20, type: WidthType.PERCENTAGE }, borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "Tanda Tangan", bold: true, size: 16 })] })] })
                ]
            }),
            new TableRow({
                children: [
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "1", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: "Isma Rezza Indrata, S.E.", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: "VP Asset & Information Technology", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({})] })
                ]
            }),
            new TableRow({
                children: [
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ text: "2", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: "Alvia Nur Prasetyo", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({ children: [new TextRun({ text: "AVP Information Technology", size: 15 })] })] }),
                    new TableCell({ borders: tableBorders, children: [new Paragraph({})] })
                ]
            })
        ]
    });

    // Rencana Tindak Lanjut Table
    const actionPlanTable = new Table({
        width: { size: 100, type: WidthType.PERCENTAGE },
        rows: [
            new TableRow({
                children: [
                    new TableCell({
                        width: { size: 100, type: WidthType.PERCENTAGE },
                        borders: tableBorders,
                        children: [
                            new Paragraph({ children: [new TextRun({ text: "1. Pemantauan harian terhadap antrean Kotak Proses dan kelancaran penerbitan QR Code TTE pada server produksi.", size: 16 })] }),
                            new Paragraph({ children: [new TextRun({ text: "2. Backup database otomatis terjadwal untuk menjamin keamanan arsip Surat, Memorandum, dan Surat Tugas.", size: 16 })] }),
                            new Paragraph({ children: [new TextRun({ text: "3. Sosialisasi penggunaan Assignment Jabatan (Plh/Plt) dan format tembusan jabatan kepada seluruh konseptor unit kerja.", size: 16 })] }),
                            new Paragraph({ children: [new TextRun({ text: "4. Pemeliharaan berkala kapasitas penyimpanan berkas lampiran dan file PDF cetak surat/memo di server.", size: 16 })] })
                        ]
                    })
                ]
            })
        ]
    });

    const doc = new Document({
        sections: [
            {
                properties: {
                    page: {
                        margin: { top: 720, bottom: 720, left: 720, right: 720 }
                    }
                },
                children: [
                    headerTable,
                    makeSectionBar("1. Detail Proyek"),
                    detailTable,
                    makeSectionBar("2. Ruang Lingkup Testing"),
                    scopeTable,
                    makeSectionBar("3. Lingkungan Pengujian"),
                    envTable,
                    makeSectionBar("4. Skenario dan Hasil Pengujian"),
                    scenarioTable,
                    makeSectionBar("5. Kriteria Pengujian"),
                    kriteriaTable,
                    makeSectionBar("6. Penguji"),
                    pengujiTable,
                    makeSectionBar("7. Pendamping"),
                    pendampingTable,
                    makeSectionBar("7. Rencana Tindak Lanjut"),
                    actionPlanTable
                ]
            }
        ]
    });

    Packer.toBuffer(doc).then(buffer => {
        fs.writeFileSync(docxPath, buffer);
        console.log(`Word DOCX successfully updated: ${docxPath} (${buffer.length} bytes)`);
        console.log('ALL UPDATED SIT FILES GENERATED SUCCESSFULLY!');
    }).catch(err => {
        console.error('Error generating DOCX:', err);
    });
}
