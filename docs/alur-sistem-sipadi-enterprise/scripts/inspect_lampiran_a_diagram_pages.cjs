const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

let html = fs.readFileSync(htmlPath, 'utf8');

// Find all diagrams 13 to 22 in Lampiran A
const diagOffsets = [];
for (let i = 13; i <= 22; i++) {
    const idx = html.indexOf(`DIAGRAM ${i}:`);
    const cardStart = html.lastIndexOf('<div class="diagram-card">', idx);
    diagOffsets.push({ diag: i, charIdx: cardStart });
}

console.log('Diagram card starts:');
diagOffsets.forEach(d => console.log(`Diagram ${d.diag}: offset ${d.charIdx}`));

// Let's test cumulative pages before each diagram in Lampiran A
const results = [];
for (let d of diagOffsets) {
    const subHtml = html.substring(0, d.charIdx) + '</body></html>';
    const tmpHtml = path.join(baseDir, 'scripts', `test_diag_pos_${d.diag}.html`);
    const tmpPdf = path.join(baseDir, 'scripts', `test_diag_pos_${d.diag}.pdf`);
    fs.writeFileSync(tmpHtml, subHtml, 'utf8');

    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    const buf = fs.readFileSync(tmpPdf, 'latin1');
    const p = (buf.match(/\/Type\s*\/Page[^s]/g) || []).length;
    results.push({ diagram: `Diagram ${d.diag}`, cumulativePagesBefore: p, landsOnPage: p + 1 });
    fs.unlinkSync(tmpHtml);
    fs.unlinkSync(tmpPdf);
}

console.table(results);
