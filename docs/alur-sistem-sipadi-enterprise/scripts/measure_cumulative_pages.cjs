const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const html = fs.readFileSync(htmlPath, 'utf8');

// Let's create an evaluation script that Edge can run with --dump-dom or let's measure in Edge.
// Wait! Edge has a feature: we can print a range of pages to PDF!
// --print-to-pdf has NO page range flag in standard CLI, BUT we can render individual pages or check page numbers by splitting HTML!

// Let's see what happens if we render from Cover up to Lampiran A, up to Lampiran B, up to Lampiran C, up to Lampiran D!
const splitKeys = [
    { name: 'Up to BAB 1', regex: /<div class="chapter-break"><\/div><h2>BAB 1/ },
    { name: 'Up to BAB 2', regex: /<div class="chapter-break"><\/div><h2>BAB 2/ },
    { name: 'Up to BAB 3', regex: /<div class="chapter-break"><\/div><h2>BAB 3/ },
    { name: 'Up to BAB 4', regex: /<div class="chapter-break"><\/div><h2>BAB 4/ },
    { name: 'Up to BAB 5', regex: /<div class="chapter-break"><\/div><h2>BAB 5/ },
    { name: 'Up to BAB 6', regex: /<div class="chapter-break"><\/div><h2>BAB 6/ },
    { name: 'Up to BAB 7', regex: /<div class="chapter-break"><\/div><h2>BAB 7/ },
    { name: 'Up to BAB 8', regex: /<div class="chapter-break"><\/div><h2>BAB 8/ },
    { name: 'Up to PENUTUP', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">PENUTUP/ },
    { name: 'Up to LAMPIRAN A', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN A/ },
    { name: 'Up to LAMPIRAN B', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN B/ },
    { name: 'Up to LAMPIRAN C', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN C/ },
    { name: 'Up to LAMPIRAN D', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN D/ },
    { name: 'END OF DOC', regex: /<\/body>/ }
];

const styleMatch = html.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const results = [];
for (let i = 0; i < splitKeys.length; i++) {
    const key = splitKeys[i];
    const match = html.search(key.regex);
    if (match === -1) {
        console.log(`Key ${key.name} NOT found`);
        continue;
    }
    const subHtml = html.substring(0, match) + '</body></html>';
    const tmpHtml = path.join(baseDir, 'scripts', `test_cum_${i}.html`);
    const tmpPdf = path.join(baseDir, 'scripts', `test_cum_${i}.pdf`);
    fs.writeFileSync(tmpHtml, subHtml, 'utf8');

    const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`;
    execSync(cmd, { stdio: 'ignore' });
    
    const pdfBuf = fs.readFileSync(tmpPdf, 'latin1');
    const pageCount = (pdfBuf.match(/\/Type\s*\/Page[^s]/g) || []).length;
    results.push({ name: key.name, cumulativePagesBeforeThis: pageCount });
    fs.unlinkSync(tmpHtml);
    fs.unlinkSync(tmpPdf);
}

console.table(results);
