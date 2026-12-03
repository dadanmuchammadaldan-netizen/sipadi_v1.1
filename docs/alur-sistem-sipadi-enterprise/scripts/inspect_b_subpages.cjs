const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const html = fs.readFileSync(htmlPath, 'utf8');

const bStart = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN B');
const cStart = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');

const prefixBeforeB = html.substring(0, bStart);
const bContent = html.substring(bStart, cStart);

// Let's split Lampiran B into its logical sections:
// 1. Heading + intro
// 2. B.1
// 3. B.2
// 4. B.3 Query 1
// 5. B.3 Query 2
// 6. B.3 Query 3
// 7. B.3 Query 4
// 8. Trailing hr / chapter break

const checkPoints = [
    { label: 'B Heading only', regex: /<h3>B\.1/ },
    { label: 'After B.1 (before hr)', regex: /<hr\/>[\s\S]*?<h3>B\.2/ },
    { label: 'After B.1 and hr', regex: /<h3>B\.2/ },
    { label: 'After B.2 (before hr)', regex: /<hr\/>[\s\S]*?<h3>B\.3/ },
    { label: 'After B.2 and hr', regex: /<h3>B\.3/ },
    { label: 'After Query 1', regex: /#### Query 2/ },
    { label: 'After Query 2', regex: /#### Query 3/ },
    { label: 'After Query 3', regex: /#### Query 4/ },
    { label: 'After Query 4 (before hr)', regex: /<hr\/>[\s\S]*?<\/body>/ },
    { label: 'Full Lampiran B', regex: /<\/body>/ }
];

const results = [];
for (let cp of checkPoints) {
    const idx = html.search(cp.regex);
    if (idx !== -1) {
        const subHtml = html.substring(0, idx) + '</body></html>';
        const tmpHtml = path.join(baseDir, 'scripts', 'tmp_cp.html');
        const tmpPdf = path.join(baseDir, 'scripts', 'tmp_cp.pdf');
        fs.writeFileSync(tmpHtml, subHtml, 'utf8');
        execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });
        const pdfBuf = fs.readFileSync(tmpPdf, 'latin1');
        const pages = (pdfBuf.match(/\/Type\s*\/Page[^s]/g) || []).length;
        results.push({ label: cp.label, totalPages: pages });
        fs.unlinkSync(tmpHtml);
        fs.unlinkSync(tmpPdf);
    }
}

console.table(results);
