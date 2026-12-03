const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

// Let's run a test compile with the fixes and see what the pages look like!
const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const scriptsDir = path.join(baseDir, 'scripts');
const diagramsDir = path.join(baseDir, 'diagrams');
const assetsDir = path.join(baseDir, 'assets');
const mdPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

let md = fs.readFileSync(mdPath, 'utf8');

// Ensure blank lines before and after code blocks and around h4
md = md.replace(/\n(#### [^\n]+)\n([^\n]+)\n```/g, '\n$1\n\n$2\n\n```');

// Read compile_enterprise_book.cjs
let compileScript = fs.readFileSync(path.join(scriptsDir, 'compile_enterprise_book.cjs'), 'utf8');

// Let's test our enhanced markdownToHtmlClean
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

function testClean(content) {
    let html = content;

    // PASS 1: Diagram Placeholders
    let diagIdx = 0;
    html = html.replace(/!\[(.*?)\]\(diagrams\/(.*?)\.svg\)[\s\S]*?```mermaid[\s\S]*?```/g, () => {
        diagIdx++;
        return `<!-- DIAGRAM_${diagIdx}_PLACEHOLDER -->`;
    });

    // PASS 2: Markdown Text Formatting
    html = html.replace(/^#### (.*$)/gim, '<h4>$1</h4>');
    html = html.replace(/^### (.*$)/gim, '<h3>$1</h3>');
    html = html.replace(/^## (.*$)/gim, '<div class="chapter-break"></div><h2>$1</h2>');
    html = html.replace(/^# (PENUTUP.*$)/gim, '<div class="chapter-break"></div><h1 class="chapter-title">$1</h1>');
    html = html.replace(/^# (LAMPIRAN.*$)/gim, '<div class="chapter-break"></div><h1 class="chapter-title">$1</h1>');
    html = html.replace(/^# (.*$)/gim, '<h1>$1</h1>');

    // Code blocks
    html = html.replace(/```(sql|text|bash|json)?\r?\n([\s\S]*?)```/g, (match, lang, code) => {
        const safeCode = code
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
        return `\n\n<div class="code-container"><div class="code-header">${(lang || 'CODE').toUpperCase()}</div><pre class="code-block ${lang || ''}"><code>${safeCode.trim()}</code></pre></div>\n\n`;
    });

    // Inline code
    html = html.replace(/`([^`]+)`/g, '<code class="inline-code">$1</code>');

    // Bold & italic
    html = html.replace(/\*\*(.*?)\*\*/gim, '<strong>$1</strong>');
    html = html.replace(/\*(.*?)\*/gim, '<em>$1</em>');

    // Horizontal rules
    html = html.replace(/^---$/gim, '<hr/>');

    // Tables
    html = html.replace(/\n\|(.*)\|\r?\n\|([-: |]+)\|\r?\n((?:\|.*\|\r?\n?)*)/g, (match, header, separator, rows) => {
        const ths = header.split('|').map(s => s.trim()).filter(s => s.length > 0).map(s => `<th>${s}</th>`).join('');
        const rowLines = rows.trim().split('\n');
        const trs = rowLines.map(r => {
            const tds = r.split('|').map(s => s.trim()).filter(s => s.length > 0).map(s => `<td>${s}</td>`).join('');
            return `<tr>${tds}</tr>`;
        }).join('\n');
        return `\n\n<table class="doc-table">\n<thead><tr>${ths}</tr></thead>\n<tbody>\n${trs}</tbody>\n</table>\n\n`;
    });

    // Lists
    html = html.replace(/^\s*-\s+(.*$)/gim, '<ul><li>$1</li></ul>');
    html = html.replace(/<\/ul>\s*<ul>/gim, '');
    html = html.replace(/^\s*\d+\.\s+(.*$)/gim, '<ol><li>$1</li></ol>');
    html = html.replace(/<\/ol>\s*<ol>/gim, '');

    // Callout notes
    html = html.replace(/> \[!NOTE\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-note"><strong>CATATAN:</strong><p>$1</p></div>');
    html = html.replace(/> \[!TIP\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-tip"><strong>PETUNJUK:</strong><p>$1</p></div>');
    html = html.replace(/> \[!IMPORTANT\]\s*([\s\S]*?)(?=\n\n|$)/gim, '<div class="callout callout-important"><strong>PENTING:</strong><p>$1</p></div>');

    // Clean redundant <hr/> before chapter-break
    html = html.replace(/<hr\/>\s*(<div class="chapter-break">)/g, '$1');
    html = html.replace(/(<div class="chapter-break"><\/div>)\s*<hr\/>/g, '$1');

    // Paragraphs
    html = html.split('\n\n').map(p => {
        p = p.trim();
        if (p.startsWith('<h') || p.startsWith('<table') || p.startsWith('<ul') || p.startsWith('<ol') || p.startsWith('<div') || p.startsWith('<hr') || p.startsWith('<!-- DIAGRAM_')) {
            return p;
        }
        if (p.length === 0) return '';
        return `<p>${p}</p>`;
    }).join('\n\n');

    // PASS 3: Inject SVGs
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

const cleanedBody = testClean(md).replace(/^[\s\S]*?(?=<div class="chapter-break"><\/div><h2>BAB 1)/i, '');
console.log('Cleaned body length:', cleanedBody.length);

// Let's test what happens between Lampiran B and C
const bStart = cleanedBody.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN B');
const cStart = cleanedBody.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');
const dStart = cleanedBody.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN D');

console.log('bStart:', bStart, 'cStart:', cStart, 'dStart:', dStart);
const bSnippet = cleanedBody.substring(bStart, cStart);
console.log('Trailing 200 chars of Lampiran B snippet:');
console.log(JSON.stringify(bSnippet.substring(bSnippet.length - 200)));
