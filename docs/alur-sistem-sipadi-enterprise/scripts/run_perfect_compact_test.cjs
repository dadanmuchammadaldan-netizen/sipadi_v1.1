const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const scriptsDir = path.join(baseDir, 'scripts');
const diagramsDir = path.join(baseDir, 'diagrams');
const assetsDir = path.join(baseDir, 'assets');
const mdPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

let md = fs.readFileSync(mdPath, 'utf8');

// Ensure blank lines before and after code blocks and around h4
md = md.replace(/\n(#### [^\n]+)\n([^\n]+)\n```/g, '\n$1\n\n$2\n\n```');

const allDiagramFiles = [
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
    { idx: 12, name: '09_class_diagram_model', title: 'MODEL ENTITY RELATIONSHIP ARSITEKTUR SIPADI' },
    { idx: 13, name: '13_dfd_level_0_konteks', title: 'DFD LEVEL 0: DIAGRAM KONTEKS GLOBAL SIPADI' },
    { idx: 14, name: '14_dfd_level_1_proses_inti', title: 'DFD LEVEL 1: ALIRAN DATA 5 PROSES INTI SIPADI' },
    { idx: 15, name: '15_dfd_level_2_kotak_proses_surat_masuk', title: 'DFD LEVEL 2: DEKOMPOSISI KOTAK PROSES & SURAT MASUK' },
    { idx: 16, name: '16_use_case_diagram_menyeluruh', title: 'USE CASE DIAGRAM: HAK AKSES & AKSI 5 AKTOR SIPADI' },
    { idx: 17, name: '17_flowchart_keputusan_kotak_proses', title: 'FLOWCHART KEPUTUSAN KOTAK PROSES (DECISION TREE)' },
    { idx: 18, name: '18_alur_integritas_hash_dan_qr_tte', title: 'FLOWCHART INTEGRITAS HASH SHA-256 & VERIFIKASI QR CODE TTE' },
    { idx: 19, name: '19_drd_physical_erd_database', title: 'DRD: PHYSICAL ENTITY RELATIONSHIP DIAGRAM DATABASE SIPADI' },
    { idx: 20, name: '20_uml_class_diagram_domain_models', title: 'UML CLASS DIAGRAM: DOMAIN MODELS & RELASI ELOQUENT LARAVEL' },
    { idx: 21, name: '21_uml_class_diagram_services_controllers', title: 'UML CLASS DIAGRAM: SERVICE, ACTION & CONTROLLER ARCHITECTURE' },
    { idx: 22, name: '22_topologi_infrastruktur_sipadi', title: 'TOPOLOGI INFRASTRUKTUR & DEPLOYMENT ENVIRONMENT SIPADI' }
];

const svgs = {};
allDiagramFiles.forEach(d => {
    const fPath = path.join(diagramsDir, `${d.name}.svg`);
    if (fs.existsSync(fPath)) svgs[d.name] = fs.readFileSync(fPath, 'utf8');
});

function markdownToHtmlClean(content) {
    let html = content;

    let diagIdx = 0;
    html = html.replace(/!\[(.*?)\]\(diagrams\/(.*?)\.svg\)[\s\S]*?```mermaid[\s\S]*?```/g, () => {
        diagIdx++;
        return `<!-- DIAGRAM_${diagIdx}_PLACEHOLDER -->`;
    });

    html = html.replace(/^#### (.*$)/gim, '<h4>$1</h4>');
    html = html.replace(/^### (.*$)/gim, '<h3>$1</h3>');
    html = html.replace(/^## (.*$)/gim, '<div class="chapter-break"></div><h2>$1</h2>');
    html = html.replace(/^# (PENUTUP.*$)/gim, '<div class="chapter-break"></div><h1 class="chapter-title">$1</h1>');
    html = html.replace(/^# (LAMPIRAN.*$)/gim, '<div class="chapter-break"></div><h1 class="chapter-title">$1</h1>');
    html = html.replace(/^# (.*$)/gim, '<h1>$1</h1>');

    html = html.replace(/```(sql|text|bash|json)?\r?\n([\s\S]*?)```/g, (match, lang, code) => {
        const safeCode = code
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
        return `\n\n<div class="code-container"><div class="code-header">${(lang || 'CODE').toUpperCase()}</div><pre class="code-block ${lang || ''}"><code>${safeCode.trim()}</code></pre></div>\n\n`;
    });

    html = html.replace(/`([^`]+)`/g, '<code class="inline-code">$1</code>');
    html = html.replace(/\*\*(.*?)\*\*/gim, '<strong>$1</strong>');
    html = html.replace(/\*(.*?)\*/gim, '<em>$1</em>');
    html = html.replace(/^---$/gim, '<hr/>');

    html = html.replace(/\n\|(.*)\|\r?\n\|([-: |]+)\|\r?\n((?:\|.*\|\r?\n?)*)/g, (match, header, separator, rows) => {
        const ths = header.split('|').map(s => s.trim()).filter(s => s.length > 0).map(s => `<th>${s}</th>`).join('');
        const rowLines = rows.trim().split('\n');
        const trs = rowLines.map(r => {
            const tds = r.split('|').map(s => s.trim()).filter(s => s.length > 0).map(s => `<td>${s}</td>`).join('');
            return `<tr>${tds}</tr>`;
        }).join('\n');
        return `\n\n<table class="doc-table">\n<thead><tr>${ths}</tr></thead>\n<tbody>\n${trs}</tbody>\n</table>\n\n`;
    });

    html = html.replace(/^\s*-\s+(.*$)/gim, '<ul><li>$1</li></ul>');
    html = html.replace(/<\/ul>\s*<ul>/gim, '');
    html = html.replace(/^\s*\d+\.\s+(.*$)/gim, '<ol><li>$1</li></ol>');
    html = html.replace(/<\/ol>\s*<ol>/gim, '');

    html = html.replace(/> \[!NOTE\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-note"><strong>CATATAN:</strong><p>$1</p></div>');
    html = html.replace(/> \[!TIP\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-tip"><strong>PETUNJUK:</strong><p>$1</p></div>');
    html = html.replace(/> \[!IMPORTANT\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-important"><strong>PENTING:</strong><p>$1</p></div>');

    // Clean redundant <hr/> before and after chapter-break
    html = html.replace(/<hr\/>\s*(<div class="chapter-break">)/g, '$1');
    html = html.replace(/(<div class="chapter-break"><\/div>)\s*<hr\/>/g, '$1');

    html = html.split('\n\n').map(p => {
        p = p.trim();
        if (p.startsWith('<h') || p.startsWith('<table') || p.startsWith('<ul') || p.startsWith('<ol') || p.startsWith('<div') || p.startsWith('<hr') || p.startsWith('<!-- DIAGRAM_')) {
            return p;
        }
        if (p.length === 0) return '';
        return `<p>${p}</p>`;
    }).join('\n\n');

    for (let i = 1; i <= 22; i++) {
        const dItem = allDiagramFiles.find(d => d.idx === i);
        if (dItem) {
            const placeholder = `<!-- DIAGRAM_${i}_PLACEHOLDER -->`;
            const svgContent = svgs[dItem.name] || '';
            const cardHtml = `
                <div class="diagram-card">
                    <div class="diagram-card-header">
                        <div class="diagram-card-title">DIAGRAM ${i}: ${dItem.title}</div>
                        <div class="diagram-card-badge">ARSITEKTUR SIPADI</div>
                    </div>
                    <div class="diagram-card-body">
                        ${svgContent}
                    </div>
                </div>
            `;
            html = html.replace(placeholder, cardHtml);
        }
    }

    return html;
}

let bodyHtml = markdownToHtmlClean(md).replace(/^[\s\S]*?(?=<div class="chapter-break"><\/div><h2>BAB 1)/i, '');

// Read original compile_enterprise_book.cjs for cover and styles
const orig = fs.readFileSync(path.join(scriptsDir, 'compile_enterprise_book.cjs'), 'utf8');
const coverMatch = orig.match(/const canvaCoverHtml = `([\s\S]*?)`;\s*function buildTableOfContents/);
const canvaCoverHtml = coverMatch ? coverMatch[1] : '';

// Get base style and apply compact code style for clean fit
let styleMatch = orig.match(/<style>([\s\S]*?)<\/style>/);
let style = styleMatch ? styleMatch[1] : '';

style += `
    h4 {
        color: #0369a1;
        font-size: 8.5pt;
        font-weight: 700;
        margin-top: 8px;
        margin-bottom: 3px;
    }
    .code-container {
        margin: 6px 0 10px 0 !important;
        page-break-inside: avoid;
    }
    .code-header {
        padding: 3px 10px !important;
        font-size: 7pt !important;
    }
    .code-block {
        padding: 6px 10px !important;
        font-size: 7.5pt !important;
        line-height: 1.35 !important;
    }
`;

function assembleTestHtml() {
    return `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Panduan & Dokumentasi Alur Sistem SIPADI</title>
    <style>${style}</style>
</head>
<body>
${canvaCoverHtml}
<div class="toc-page-container">
    <div class="toc-header-bar">
        <div class="toc-main-heading">DAFTAR ISI</div>
        <div class="toc-col-label">Halaman</div>
    </div>
    <div class="toc-list">TOC PLACEHOLDER</div>
</div>
${bodyHtml}
</body>
</html>`;
}

const fullTestHtml = assembleTestHtml();
const testHtmlFile = path.join(baseDir, 'scripts', 'test_perfect_compact.html');
const testPdfFile = path.join(baseDir, 'scripts', 'test_perfect_compact.pdf');
fs.writeFileSync(testHtmlFile, fullTestHtml, 'utf8');

console.log('Rendering complete test PDF...');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${testPdfFile}" --print-to-pdf-no-header file:///${testHtmlFile.replace(/\\/g, '/')}`, { stdio: 'ignore' });

const pdfBuf = fs.readFileSync(testPdfFile, 'latin1');
const totalP = (pdfBuf.match(/\/Type\s*\/Page[^s]/g) || []).length;
console.log('>>> TOTAL PAGES IN PERFECT COMPACT PDF:', totalP);

const splitKeys = [
    { name: 'BAB 1', regex: /<div class="chapter-break"><\/div><h2>BAB 1/ },
    { name: 'BAB 2', regex: /<div class="chapter-break"><\/div><h2>BAB 2/ },
    { name: 'BAB 3', regex: /<div class="chapter-break"><\/div><h2>BAB 3/ },
    { name: 'BAB 4', regex: /<div class="chapter-break"><\/div><h2>BAB 4/ },
    { name: 'BAB 5', regex: /<div class="chapter-break"><\/div><h2>BAB 5/ },
    { name: 'BAB 6', regex: /<div class="chapter-break"><\/div><h2>BAB 6/ },
    { name: 'BAB 7', regex: /<div class="chapter-break"><\/div><h2>BAB 7/ },
    { name: 'BAB 8', regex: /<div class="chapter-break"><\/div><h2>BAB 8/ },
    { name: 'PENUTUP', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">PENUTUP/ },
    { name: 'LAMPIRAN A', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN A/ },
    { name: 'LAMPIRAN B', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN B/ },
    { name: 'LAMPIRAN C', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN C/ },
    { name: 'LAMPIRAN D', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN D/ },
    { name: 'END OF DOC', regex: /<\/body>/ }
];

const results = [];
for (let i = 0; i < splitKeys.length; i++) {
    const key = splitKeys[i];
    const match = fullTestHtml.search(key.regex);
    if (match === -1) continue;
    const subHtml = fullTestHtml.substring(0, match) + '</body></html>';
    const tmpHtml = path.join(baseDir, 'scripts', `test_cum_pc_${i}.html`);
    const tmpPdf = path.join(baseDir, 'scripts', `test_cum_pc_${i}.pdf`);
    fs.writeFileSync(tmpHtml, subHtml, 'utf8');

    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    
    const buf = fs.readFileSync(tmpPdf, 'latin1');
    const pageCount = (buf.match(/\/Type\s*\/Page[^s]/g) || []).length;
    results.push({ name: key.name, startPage: pageCount + 1, cumulativePagesBefore: pageCount });
    fs.unlinkSync(tmpHtml);
    fs.unlinkSync(tmpPdf);
}

console.table(results);
