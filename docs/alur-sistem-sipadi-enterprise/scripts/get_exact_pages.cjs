const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const html = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');

// Extract style
const styleMatch = html.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const parts = html.split('<div class="chapter-break"></div>');
const tmpDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts';
if (!fs.existsSync(tmpDir)) fs.mkdirSync(tmpDir, { recursive: true });

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

let currentPage = 1;
const tocReport = [];

parts.forEach((p, idx) => {
    let partHtml = '';
    if (idx === 0) {
        partHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body>${p}</body></html>`;
    } else {
        partHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body>${p}</body></html>`;
    }
    const tmpHtml = path.join(tmpDir, `part_${idx}.html`);
    const tmpPdf = path.join(tmpDir, `part_${idx}.pdf`);
    fs.writeFileSync(tmpHtml, partHtml, 'utf8');

    const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`;
    try {
        execSync(cmd, { stdio: 'ignore' });
        const pdfContent = fs.readFileSync(tmpPdf, 'latin1');
        const countMatch = pdfContent.match(/\/Type\s*\/Page[^s]/g);
        const pages = countMatch ? countMatch.length : 1;
        const titleMatch = p.match(/<h2>(.*?)<\/h2>/);
        const title = titleMatch ? titleMatch[1] : (idx === 0 ? 'Cover & DAFTAR ISI' : 'Part ' + idx);
        
        tocReport.push({ idx, title, pages, startPage: currentPage, endPage: currentPage + pages - 1 });
        currentPage += pages;
    } catch(e) {
        console.error('Error on part', idx, e.message);
    }
});

console.log('PAGE BREAKDOWN ACROSS CHAPTERS:');
console.table(tocReport);
