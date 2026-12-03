<?php

require __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);

$html = <<<'HTML'
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SOP Pengelolaan Penugasan Plh - SIPADI</title>
    <style>
        @page {
            margin: 1.5cm 1.5cm 1.5cm 1.5cm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 10.5pt;
            line-height: 1.5;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header-title {
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-sub {
            font-size: 9pt;
            color: #64748b;
        }
        .alert-box {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-title {
            font-weight: bold;
            color: #b91c1c;
            font-size: 11pt;
            margin-bottom: 4px;
        }
        .alert-desc {
            color: #7f1d1d;
            font-size: 9.5pt;
            line-height: 1.4;
        }
        .section-title {
            font-size: 12pt;
            font-weight: bold;
            color: #1e3a8a;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 4px;
            margin-top: 20px;
            margin-bottom: 12px;
        }
        .card {
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            border-radius: 6px;
            padding: 12px 15px;
            margin-bottom: 15px;
        }
        .card-header {
            font-weight: bold;
            font-size: 11pt;
            color: #0f172a;
            margin-bottom: 6px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 15px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
            font-size: 9.5pt;
        }
        table.data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: bold;
        }
        .flow-step {
            display: block;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #3b82f6;
            padding: 8px 12px;
            margin-bottom: 8px;
            font-size: 9.5pt;
        }
        .flow-step-num {
            font-weight: bold;
            color: #2563eb;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 8.5pt;
            font-weight: bold;
        }
        .badge-info { background-color: #e0f2fe; color: #0369a1; }
        .badge-warning { background-color: #fef3c7; color: #92400e; }
        .badge-success { background-color: #dcfce7; color: #15803d; }
        .footer {
            margin-top: 30px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            font-size: 8.5pt;
            color: #94a3b8;
            text-align: center;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">STANDAR OPERASIONAL PROSEDUR (SOP)</div>
                <div class="header-title" style="font-size: 12pt; color: #2563eb;">PENGELOLAAN PENUGASAN PLH (PELAKSANA HARIAN)</div>
                <div class="header-sub">Sistem Informasi Pengelolaan Arsip dan Dokumen Terintegrasi (SIPADI) &bull; Panduan Khusus Superadmin</div>
            </td>
        </tr>
    </table>

    <div class="alert-box">
        <div class="alert-title">&#9888; ATURAN EMAS (THE GOLDEN RULE)</div>
        <div class="alert-desc">
            <strong>DILARANG KERAS</strong> mengubah jabatan atau membuat akun baru di menu <strong>Master Karyawan</strong> untuk urusan Plh/Plt!<br>
            Jangan pernah membuat NIK samaran (seperti <em>.plh</em> atau <em>.plt</em>). 1 Karyawan hanya memiliki <strong>1 Akun Resmi (NIK Asli)</strong>.<br>
            <strong>Semua urusan penunjukan Plh wajib dilakukan di menu: <u>Jabatan Assignment</u>.</strong>
        </div>
    </div>

    <div class="section-title">1. KONSEP DASAR MULTI-ASSIGNMENT SIPADI</div>
    <p style="margin-top: 4px; font-size: 9.5pt;">
        Untuk mencegah kebingungan, pahami 3 pilar penugasan pada sistem SIPADI:
    </p>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25%;">Elemen</th>
                <th style="width: 35%;">Penjelasan</th>
                <th style="width: 40%;">Contoh Nyata</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Karyawan</strong><br><span style="color: #64748b; font-size: 8.5pt;">(Identitas Orang)</span></td>
                <td>Akun fisik manusia (KTP/NIK, Nama Lengkap, Email, Password login).</td>
                <td><strong>Bpk. Budi S.</strong><br>(NIK: <code>19850101xxxx</code>) &bull; Hanya 1 akun.</td>
            </tr>
            <tr>
                <td><strong>Jabatan</strong><br><span style="color: #64748b; font-size: 8.5pt;">(Kursi Posisi)</span></td>
                <td>Kursi struktural/fungsional di organisasi.</td>
                <td><strong>Direktur Operasi & Komersial</strong></td>
            </tr>
            <tr>
                <td><strong>Assignment</strong><br><span style="color: #64748b; font-size: 8.5pt;">(Siapa Menduduki)</span></td>
                <td>Hubungan orang yang menduduki kursi, statusnya, serta masa berlakunya.</td>
                <td>Bpk. Budi S. ditugaskan sebagai <span class="badge badge-warning">PLH</span> (10 Nov 2026 s/d 13 Nov 2026).</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">2. ALUR KEPUTUSAN PENUGASAN PLH</div>
    <div class="card">
        <div class="card-header">Tahap Awal: Akses Menu Sistem</div>
        <div style="font-size: 9.5pt;">
            Login sebagai <strong>Superadmin</strong> &rarr; Pilih menu navigasi sidebar <strong>Jabatan Assignment</strong> (URL: <code>/superadmin/jabatan-assignment</code>).
        </div>
    </div>

    <div style="margin-top: 10px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 49%; vertical-align: top; padding-right: 5px;">
                    <div style="border: 1px solid #bfdbfe; background-color: #eff6ff; padding: 10px; border-radius: 5px;">
                        <div style="font-weight: bold; color: #1e40af; font-size: 10pt; margin-bottom: 6px;">
                            PILIHAN 1: Perpanjangan Waktu / Aktifkan Kembali
                        </div>
                        <div style="font-size: 8.5pt; color: #1e3a8a; margin-bottom: 8px;">
                            <em>Gunakan jika pegawai yang bersangkutan sudah pernah menjadi Plh jabatan ini dan datanya sudah ada di tabel:</em>
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 1:</span> Cari nama pegawai di tabel Jabatan Assignment.
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 2:</span> Klik tombol <strong>Edit (&#9998;)</strong> pada baris tersebut.
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 3:</span> Ubah <strong>Status</strong> menjadi <span class="badge badge-success">Aktif</span>.
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 4:</span> Sesuaikan <strong>Tanggal Mulai & Selesai</strong> yang baru.
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 5:</span> Update No. SK & Berkas PDF (jika ada), lalu klik <strong>Simpan Perubahan</strong>.
                        </div>
                    </div>
                </td>
                <td style="width: 49%; vertical-align: top; padding-left: 5px;">
                    <div style="border: 1px solid #bbf7d0; background-color: #f0fdf4; padding: 10px; border-radius: 5px;">
                        <div style="font-weight: bold; color: #166534; font-size: 10pt; margin-bottom: 6px;">
                            PILIHAN 2: Penunjukan Plh Baru / SK Baru
                        </div>
                        <div style="font-size: 8.5pt; color: #14532d; margin-bottom: 8px;">
                            <em>Gunakan jika pertama kali menjadi Plh jabatan ini, atau jika ingin arsip nomor SK tercatat terpisah:</em>
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 1:</span> Klik tombol <strong>[+ Tambah Assignment]</strong> di kanan atas.
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 2:</span> Pilih <strong>Karyawan</strong>: Nama Pegawai (NIK Asli).
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 3:</span> Pilih <strong>Jabatan</strong> yang akan di-Plh-kan.
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 4:</span> Pilih <strong>Tipe Assignment</strong>: <span class="badge badge-warning">PLH</span>.
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-num">Langkah 5:</span> Isi Tanggal Periode, No. SK, lampirkan PDF SK, lalu klik <strong>Simpan Assignment</strong>.
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="page-break"></div>

    <div class="section-title">3. TANYA JAWAB PENTING & KEAMANAN DATA (FAQ)</div>

    <div class="card">
        <div class="card-header">&#10004; Apakah Penunjukan Plh Berdampak ke Dokumen Surat yang Sudah Terbit?</div>
        <div style="font-size: 9.5pt; color: #334155;">
            <strong>TIDAK BERDAMPAK SAMA SEKALI.</strong><br>
            Sistem SIPADI menggunakan mekanisme <em>Snapshot</em> (tersimpan di <code>WorkflowAssignmentSnapshot</code> dan <code>SuratKeluarPemeriksa</code>). Saat surat ditandatangani/diparaf, nama pejabat dan gelarnya pada detik itu langsung dikunci permanen. Dokumen lama tidak akan pernah berubah atau rusak meskipun pejabat Plh dinonaktifkan kemudian hari.
        </div>
    </div>

    <div class="card">
        <div class="card-header">&#10004; Bagaimana Jika dalam 1 Surat Ada Pejabat Definitif dan Plh Sekaligus?</div>
        <div style="font-size: 9.5pt; color: #334155;">
            <strong>SANGAT AMAN.</strong>
            <ul style="margin: 4px 0 0 18px; padding: 0;">
                <li><strong>Tembusan (Cc):</strong> Surat bisa ditembuskan ke Pejabat Definitif dan Plh sekaligus. Keduanya akan menerima arsip dokumen di inbox masing-masing secara independen.</li>
                <li><strong>Pemeriksa (Reviewer / Paraf):</strong> Sistem memeriksa antrean surat berdasarkan <code>assignment_id</code>. Saat pejabat Plh login dan membuka kotak proses, dokumen otomatis masuk ke antrean tugas paraf beliau sebagai Plh.</li>
                <li><strong>Penandatangan:</strong> Judul penandatangan pada lembar naskah otomatis berbunyi resmi: <em>"Plh. [Nama Jabatan]"</em>.</li>
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card-header">&#10004; Bagaimana Cara Mengakhiri Masa Tugas Plh?</div>
        <div style="font-size: 9.5pt; color: #334155;">
            Jika masa tugas sudah selesai atau pejabat definitif telah aktif kembali sebelum masa Plh berakhir:
            <ol style="margin: 4px 0 0 18px; padding: 0;">
                <li>Buka menu <strong>Jabatan Assignment</strong>.</li>
                <li>Klik tombol <strong>Edit (&#9998;)</strong> pada baris assignment Plh tersebut.</li>
                <li>Ubah kolom <strong>Status</strong> menjadi <span class="badge badge-info">Tidak Aktif</span> (atau sesuaikan tanggal selesainya menjadi hari ini).</li>
                <li>Klik <strong>Simpan Perubahan</strong>. Selesai. Jabatan definitif pegawai tersebut tidak terganggu sama sekali.</li>
            </ol>
        </div>
    </div>

    <div class="card" style="border-left: 4px solid #f59e0b; background-color: #fffbeb;">
        <div class="card-header" style="color: #b45309;">&#9888; Catatan Mengenai Data Masa Lalu (Larangan Hapus/Drop)</div>
        <div style="font-size: 9.5pt; color: #92400e;">
            Jangan pernah menghapus (DELETE / DROP) baris data karyawan atau assignment lama yang statusnya tidak aktif. Data tersebut tetap dibutuhkan oleh sistem sebagai relasi riwayat audit pada surat-surat yang pernah ditandatangani di masa lalu.
        </div>
    </div>

    <div class="footer">
        Dokumen SOP Resmi Internal SIPADI &bull; Generated: November 2026 &bull; Tim Pengembang SIPADI
    </div>

</body>
</html>
HTML;

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$outputPath = __DIR__ . '/../docs/SOP_PANDUAN_PENUNJUKAN_PLH_SUPERADMIN.pdf';
file_put_contents($outputPath, $dompdf->output());

echo "PDF_SUCCESS: " . realpath($outputPath) . "\n";
