const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const mdPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');
const diagramsDir = path.join(baseDir, 'diagrams');

let md = fs.readFileSync(mdPath, 'utf8');

// Step 1: Replace diagrams 1-12 with placeholders
let diag1to12 = 0;
md = md.replace(/!\[(.*?)\]\(diagrams\/(.*?)\.svg\)[\s\S]*?```mermaid[\s\S]*?```/g, () => {
    diag1to12++;
    return `<!-- DIAGRAM_${diag1to12}_PLACEHOLDER -->`;
});
console.log("Diagrams 1-12 converted to placeholders. Count =", diag1to12);

// Step 2: Run Markdown formatting
let html = md;
html = html.replace(/^### (.*$)/gim, '<h3>$1</h3>');
html = html.replace(/^## (.*$)/gim, '<div class="chapter-break"></div><h2>$1</h2>');
html = html.replace(/^# (PENUTUP.*$)/gim, '<div class="chapter-break"></div><h1 class="chapter-title">$1</h1>');
html = html.replace(/^# (LAMPIRAN.*$)/gim, '<div class="chapter-break"></div><h1 class="chapter-title">$1</h1>');
html = html.replace(/^# (.*$)/gim, '<h1>$1</h1>');

// Code blocks
html = html.replace(/```(sql|text|bash|json)?\r?\n([\s\S]*?)```/g, (match, lang, code) => {
    const safeCode = code.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    return `<div class="code-container"><div class="code-header">${(lang || 'CODE').toUpperCase()}</div><pre class="code-block ${lang || ''}"><code>${safeCode.trim()}</code></pre></div>`;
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
    return `\n<table class="doc-table">\n<thead><tr>${ths}</tr></thead>\n<tbody>\n${trs}</tbody>\n</table>\n`;
});

// Lists
html = html.replace(/^\s*-\s+(.*$)/gim, '<ul><li>$1</li></ul>');
html = html.replace(/<\/ul>\s*<ul>/gim, '');
html = html.replace(/^\s*\d+\.\s+(.*$)/gim, '<ol><li>$1</li></ol>');
html = html.replace(/<\/ol>\s*<ol>/gim, '');

// Paragraphs
html = html.split('\n\n').map(p => {
    p = p.trim();
    if (p.startsWith('<h') || p.startsWith('<table') || p.startsWith('<ul') || p.startsWith('<ol') || p.startsWith('<div') || p.startsWith('<hr') || p.startsWith('<!-- DIAGRAM_')) {
        return p;
    }
    if (p.length === 0) return '';
    return `<p>${p}</p>`;
}).join('\n\n');

// Step 3: Now inject SVGs cleanly!
const svg22 = fs.readFileSync(path.join(diagramsDir, '22_topologi_infrastruktur_sipadi.svg'), 'utf8');
const p22 = `<!-- DIAGRAM_22_PLACEHOLDER -->`;
const card22 = `
    <div class="diagram-card">
        <div class="diagram-card-header">
            <div class="diagram-card-title">DIAGRAM 22: TOPOLOGI INFRASTRUKTUR & DEPLOYMENT ENVIRONMENT SIPADI</div>
            <div class="diagram-card-badge">ARSITEKTUR SIPADI</div>
        </div>
        <div class="diagram-card-body">
            ${svg22}
        </div>
    </div>
`;
html = html.replace(p22, card22);

// Check if any corrupted <em> tag exists in SVG 22
const hasCorruptedEm = html.includes('<em>') && html.indexOf('<em>', html.indexOf('DIAGRAM 22:')) !== -1 && html.indexOf('<em>', html.indexOf('DIAGRAM 22:')) < html.indexOf('</svg>', html.indexOf('DIAGRAM 22:'));
console.log("Is there corrupted <em> inside SVG 22?", hasCorruptedEm);
console.log("Check if raw CSS fill:rgb is outside style:", html.includes('<style>') && !html.includes('weight:600!important;}#diagram_l_9weight'));
