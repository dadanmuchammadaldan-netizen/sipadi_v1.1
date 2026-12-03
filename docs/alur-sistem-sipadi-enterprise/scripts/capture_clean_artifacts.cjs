const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

const fullHtml = fs.readFileSync(htmlPath, 'utf8');

// Extract styles
const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

// 1. Full TOC container
const tocMatch = fullHtml.match(/<div class="toc-page-container">([\s\S]*?)<\/div>\s*<\/div>/);
const tocContent = tocMatch ? `<div class="toc-page-container">${tocMatch[1]}</div></div>` : '';

const testPages = [
    {
        name: 'preview_final_toc_full.png',
        body: tocContent,
        width: 900,
        height: 1200
    },
    {
        name: 'preview_lampiran_a_drd.png',
        body: `
            <div style="padding: 20px;">
                <h1 class="chapter-title">LAMPIRAN A: Suplemen Diagram Rekayasa Sistem</h1>
                <h3>A.7 DRD (Diagram Relasi Data / Physical Database ERD - Crow's Foot)</h3>
                ${fs.readFileSync(path.join(baseDir, 'diagrams', '19_drd_physical_erd_database.svg'), 'utf8')}
            </div>
        `,
        width: 1100,
        height: 900
    },
    {
        name: 'preview_lampiran_b_sql.png',
        body: `
            <div style="padding: 20px;">
                <h1 class="chapter-title">LAMPIRAN B: Panduan Logika Bisnis & Katalog Query SQL Kritis</h1>
                <h3>B.3 Katalog Query SQL Kritis untuk Investigasi & Audit (DBA / DevOps)</h3>
                <h4>Query 1: Pelacakan Jejak Audit Dokumen & Riwayat Persetujuan</h4>
                <div class="code-container">
                    <div class="code-header">SQL</div>
                    <pre class="code-block sql"><code>SELECT 
    h.created_at AS waktu_aksi,
    k.nama AS nama_pegawai,
    j.nama_jabatan,
    h.action AS jenis_aksi,
    h.notes AS catatan_koreksi
FROM tb_history h
LEFT JOIN tb_jabatan_assignment ja ON h.assignment_id = ja.id
LEFT JOIN tb_karyawan k ON ja.id_karyawan = k.id
LEFT JOIN tb_jabatan j ON ja.id_jabatan = j.id
WHERE h.document_type = 'Memo' AND h.document_id = :id_memo
ORDER BY h.created_at ASC;</code></pre>
                </div>
            </div>
        `,
        width: 1000,
        height: 600
    },
    {
        name: 'preview_lampiran_c_health.png',
        body: `
            <div style="padding: 20px;">
                <h1 class="chapter-title">LAMPIRAN C: Laporan Kesehatan Sistem & Bug Tracking</h1>
                <h3>C.1 Matriks Status Kesehatan Sistem Terkini (System Health Matrix)</h3>
                <table class="doc-table">
                    <thead>
                        <tr><th>Nama Modul / Komponen</th><th>Status Operasional</th><th>Tingkat Kesiapan</th><th>Catatan Keandalan</th></tr>
                    </thead>
                    <tbody>
                        <tr><td><strong>Modul Rekam & Drafting</strong></td><td><span style="color:#059669; font-weight:700;">HEALTHY / STABIL</span></td><td>Production Ready</td><td>Penyusunan Surat Keluar, Memorandum (MM), Surat Tugas, dan Surat Masuk berjalan optimal.</td></tr>
                        <tr><td><strong>Kotak Proses & Review Berjenjang</strong></td><td><span style="color:#059669; font-weight:700;">HEALTHY / STABIL</span></td><td>Production Ready</td><td>Mekanisme paraf berurutan (sequential review), pengembalian draf revisi, dan finalisasi berfungsi akurat.</td></tr>
                        <tr><td><strong>Penerbitan TTE & QR Code</strong></td><td><span style="color:#059669; font-weight:700;">SECURE / STABIL</span></td><td>Production Ready</td><td>Komputasi hash SHA-256 dan stamping QR Code pada berkas PDF sah bekerja presisi dan dapat diverifikasi publik.</td></tr>
                        <tr><td><strong>Pencarian & Repositori Arsip</strong></td><td><span style="color:#059669; font-weight:700;">HEALTHY / STABIL</span></td><td>Production Ready</td><td>Penguncian status arsip (read-only immutability) dan pengunduhan berkas PDF resmi terproteksi dari perubahan.</td></tr>
                    </tbody>
                </table>
            </div>
        `,
        width: 1000,
        height: 500
    }
];

testPages.forEach(p => {
    const pageHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body>${p.body}</body></html>`;
    const tmpFile = path.join(baseDir, 'scripts', `tmp_${p.name}.html`);
    const outFile = path.join(artifactDir, p.name);
    fs.writeFileSync(tmpFile, pageHtml, 'utf8');

    const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=${p.width},${p.height} --screenshot="${outFile}" file:///${tmpFile.replace(/\\/g, '/')}`;
    try {
        execSync(cmd, { stdio: 'ignore' });
        console.log(`Saved screenshot: ${outFile}`);
    } catch(e) {
        console.error('Error on', p.name, e.message);
    }
});
