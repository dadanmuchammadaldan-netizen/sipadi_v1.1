const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

let html = fs.readFileSync(htmlPath, 'utf8');

// Remove redundant <hr/> immediately before <div class="chapter-break">
const cleanedHtml = html.replace(/<hr\/>\s*(<div class="chapter-break">)/g, '$1');

const testHtml = path.join(baseDir, 'scripts', 'test_no_redundant_hr.html');
const testPdf = path.join(baseDir, 'scripts', 'test_no_redundant_hr.pdf');
fs.writeFileSync(testHtml, cleanedHtml, 'utf8');

console.log('Rendering test PDF without redundant <hr/>...');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${testPdf}" --print-to-pdf-no-header file:///${testHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });

const pdfBuf = fs.readFileSync(testPdf, 'latin1');
const totalPages = (pdfBuf.match(/\/Type\s*\/Page[^s]/g) || []).length;
console.log('Total pages in test PDF:', totalPages);

// Now let's run the cumulative measurement on cleanedHtml to see the exact page of every section!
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
    const match = cleanedHtml.search(key.regex);
    if (match === -1) continue;
    const subHtml = cleanedHtml.substring(0, match) + '</body></html>';
    const tmpHtml = path.join(baseDir, 'scripts', `test_cum_clean_${i}.html`);
    const tmpPdf = path.join(baseDir, 'scripts', `test_cum_clean_${i}.pdf`);
    fs.writeFileSync(tmpHtml, subHtml, 'utf8');

    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    
    const buf = fs.readFileSync(tmpPdf, 'latin1');
    const pageCount = (buf.match(/\/Type\s*\/Page[^s]/g) || []).length;
    results.push({ name: key.name, startPage: pageCount + 1, cumulativePagesBefore: pageCount });
    fs.unlinkSync(tmpHtml);
    fs.unlinkSync(tmpPdf);
}

console.table(results);
