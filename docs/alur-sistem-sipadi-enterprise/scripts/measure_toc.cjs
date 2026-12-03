const http = require('http');
const { exec } = require('child_process');
const fs = require('fs');

const testHtml = `
<!DOCTYPE html>
<html>
<head>
<style>
    @page { size: A4 portrait; margin: 16mm 14mm 16mm 14mm; }
    body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
    .toc-page-container {
        page-break-after: always;
        box-sizing: border-box;
    }
    .toc-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 4px;
        margin-bottom: 8px;
    }
    .toc-main-heading { font-size: 14pt; font-weight: 800; color: #0f172a; letter-spacing: 1px; }
    .toc-col-label { font-size: 8pt; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
    .toc-list { display: flex; flex-direction: column; }
    .toc-item { display: flex; align-items: baseline; margin-bottom: 1px; }
    .toc-item.toc-bab { margin-top: 4px; margin-bottom: 1px; font-weight: 700; font-size: 8pt; color: #0369a1; }
    .toc-item.toc-sub { font-size: 7.5pt; color: #334155; padding-left: 10px; }
    .toc-item.toc-appendix { margin-top: 5px; margin-bottom: 1px; font-weight: 700; font-size: 8pt; color: #0f766e; }
    .toc-dots { flex: 1; border-bottom: 1px dotted #94a3b8; margin: 0 5px; position: relative; top: -3px; }
    .toc-page { font-weight: 700; color: #0f172a; text-align: right; min-width: 18px; }
</style>
</head>
<body>
<div class="toc-page-container" id="toc-box">
    <div class="toc-header-bar">
        <div class="toc-main-heading">DAFTAR ISI</div>
        <div class="toc-col-label">Halaman</div>
    </div>
    <div class="toc-list" id="list">
    </div>
</div>
<script>
    const list = document.getElementById('list');
    const items = [
        { type: 'bab', title: 'BAB 1   PETA GLOBAL SISTEM, MULTI-ASSIGNMENT & TATA KELOLA AKTOR', page: 3 },
        { type: 'sub', title: '1.1 Gambaran Umum & Siklus Dokumen SIPADI', page: 3 },
        { type: 'sub', title: '1.2 Konsep Multi-Assignment (Definitif, Plh, Plt)', page: 3 },
        { type: 'sub', title: '1.3 Matriks Aktor Sistem & Wewenang', page: 3 },
        { type: 'sub', title: '1.4 Flowchart Alur Global SIPADI', page: 4 },
        { type: 'sub', title: '1.5 Alur Aktivitas & Peran Aktor SIPADI', page: 5 },
        { type: 'sub', title: '1.6 Tata Kelola Pembuatan & Penambahan Assignment Jabatan', page: 6 },

        { type: 'bab', title: 'BAB 2   ARSITEKTUR TRANSISI ERA: 100% ASSIGNMENT', page: 7 },
        { type: 'sub', title: '2.1 Karakteristik Dokumen SIPADI (Era Legacy, Hybrid, Modern SSOT)', page: 7 },
        { type: 'sub', title: '2.2 Strict Write Path (Gerbang Tunggal Penyimpanan Data Baru)', page: 7 },
        { type: 'sub', title: '2.3 Fallback Read Path (Mekanisme Tampil & Cetak Data Historis)', page: 7 },
        { type: 'sub', title: '2.4 Kebijakan Data: Zero Database Alteration & Proteksi Arsip', page: 8 },
        { type: 'sub', title: '2.5 Diagram Resolusi Data (Dual-Engine Read Adapter)', page: 8 },

        { type: 'bab', title: 'BAB 3   ALUR MODUL REKAM (SURAT KELUAR, MEMO, SURAT MASUK & TUGAS)', page: 9 },
        { type: 'sub', title: '3.1 Perekaman Surat Keluar (Internal & Eksternal)', page: 9 },
        { type: 'sub', title: '3.2 Perekaman Memorandum Elektronik (Tata Kelola Mandiri & Kode MM)', page: 9 },
        { type: 'sub', title: '3.3 Perekaman Surat Masuk Eksternal (Scan PDF, Sekretariat & Agenda)', page: 10 },
        { type: 'sub', title: '3.4 Perekaman Surat Tugas', page: 11 },
        { type: 'sub', title: '3.5 Validasi Tujuan (Kepada), Tembusan (Jabatan Saja) & Rantai Pemeriksa', page: 11 },
        { type: 'sub', title: '3.6 Activity Diagram Modul Rekam', page: 12 },

        { type: 'bab', title: 'BAB 4   ALUR MODUL KOTAK PROSES (DRAFT, PERSETUJUAN, FINALISASI)', page: 13 },
        { type: 'sub', title: '4.1 Tahap 1: Draft & Penataan Urutan Pemeriksa (Surat Keluar vs Memo)', page: 13 },
        { type: 'sub', title: '4.2 Tahap 2: Persetujuan / Review Berjenjang (Pemeriksa)', page: 13 },
        { type: 'sub', title: '4.3 Tahap 3: Penandatanganan Elektronik (TTE / QR Code Sah)', page: 14 },
        { type: 'sub', title: '4.4 Tahap 4: Finalisasi, Penomoran Otomatis & Trigger Distribusi', page: 14 },
        { type: 'sub', title: '4.5 Sequence Diagram Kotak Proses', page: 15 },

        { type: 'bab', title: 'BAB 5   ALUR SURAT & MEMORANDUM (MASUK, TEMBUSAN, DISPOSISI)', page: 16 },
        { type: 'sub', title: '5.1 Distribusi Otomatis ke Kotak Masuk & Tembusan', page: 16 },
        { type: 'sub', title: '5.2 Manajemen Status Baca (Tracking Unread ke Read)', page: 16 },
        { type: 'sub', title: '5.3 Rantai Disposisi Berjenjang (Instruksi & Target Jabatan)', page: 17 },
        { type: 'sub', title: '5.4 Flowchart Alur Distribusi & Disposisi', page: 18 },

        { type: 'bab', title: 'BAB 6   ALUR MODUL ARSIP SIPADI', page: 19 },
        { type: 'sub', title: '6.1 Repositori Dokumen Sah & Kode Klasifikasi Arsip', page: 19 },
        { type: 'sub', title: '6.2 Hak Keterbacaan Dokumen (Unit Kerja vs Korporasi)', page: 19 },
        { type: 'sub', title: '6.3 Pencarian Cepat, Filter Metadata & Unduh PDF Resmi', page: 19 },
        { type: 'sub', title: '6.4 Flowchart Modul Arsip SIPADI', page: 20 },

        { type: 'bab', title: 'BAB 7   ALUR MODUL BATAL (SURAT KELUAR & MEMORANDUM)', page: 21 },
        { type: 'sub', title: '7.1 Pembatalan Dokumen Draft vs Pembatalan Dokumen Sah', page: 21 },
        { type: 'sub', title: '7.2 Dampak Transaksional & Sistematis Pembatalan', page: 21 },
        { type: 'sub', title: '7.3 Pengembalian Kuota Nomor & Audit Log Pembatalan', page: 22 },
        { type: 'sub', title: '7.4 Siklus Status Dokumen SIPADI', page: 22 },
        { type: 'sub', title: '7.5 Flowchart Tata Kelola Pembatalan Dokumen', page: 23 },

        { type: 'bab', title: 'BAB 8   CLASS DIAGRAM & MODEL ENTITY RELATIONSHIP', page: 24 },
        { type: 'sub', title: '8.1 Model Inti Transaksi Surat, Memo & Surat Masuk', page: 24 },
        { type: 'sub', title: '8.2 Model Arsitektur SSOT Jabatan', page: 24 },
        { type: 'sub', title: '8.3 Model Master Organisasi & Penugasan', page: 24 },
        { type: 'sub', title: '8.4 Entity Relationship Diagram Arsitektur SIPADI', page: 25 },

        { type: 'appendix', title: 'PENUTUP: Komitmen Tata Kelola Digital & Integritas Dokumen', page: 26 },
        { type: 'appendix', title: 'LAMPIRAN A: Suplemen 10 Diagram Rekayasa Sistem (DFD, Use Case, DRD, Class, Topologi)', page: 27 },
        { type: 'appendix', title: 'LAMPIRAN B: Panduan Logika Bisnis & Katalog Query SQL Kritis (DBA/Audit)', page: 37 },
        { type: 'appendix', title: 'LAMPIRAN C: Laporan Kesehatan Sistem & Bug Tracking (Health Matrix & Backlog)', page: 40 },
        { type: 'appendix', title: 'LAMPIRAN D: Tanya-Jawab Teknis & Operasional (FAQ / Q&A)', page: 43 }
    ];

    items.forEach(it => {
        const div = document.createElement('div');
        div.className = 'toc-item toc-' + it.type;
        div.innerHTML = '<span class="toc-title">' + it.title + '</span><span class="toc-dots"></span><span class="toc-page">' + it.page + '</span>';
        list.appendChild(div);
    });

    const box = document.getElementById('toc-box');
    const h = box.scrollHeight;
    console.log("Total height px:", h);
    fetch('/measure?h=' + h);
</script>
</body>
</html>
`;

fs.writeFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/test_toc_measure.html', testHtml, 'utf8');

const server = http.createServer((req, res) => {
    if (req.url === '/') {
        res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        res.end(testHtml);
        return;
    }
    if (req.url.startsWith('/measure')) {
        const u = new URL(req.url, 'http://localhost:9892');
        console.log("MEASURED TOC HEIGHT (PX):", u.searchParams.get('h'));
        res.end('OK');
        setTimeout(() => process.exit(0), 500);
        return;
    }
});

server.listen(9892, () => {
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu http://localhost:9892/`;
    exec(edgeCmd);
});
