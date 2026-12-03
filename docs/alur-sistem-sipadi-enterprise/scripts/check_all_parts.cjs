const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const html = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');

const styleMatch = html.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const parts = html.split('<div class="chapter-break"></div>');
const tmpDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

let cur = 1;
parts.forEach((p, idx) => {
    const tmpHtml = path.join(tmpDir, `full_part_${idx}.html`);
    const tmpPdf = path.join(tmpDir, `full_part_${idx}.pdf`);
    fs.writeFileSync(tmpHtml, `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body>${p}</body></html>`, 'utf8');
    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    const content = fs.readFileSync(tmpPdf, 'latin1');
    const pCount = (content.match(/\/Type\s*\/Page[^s]/g) || []).length;
    const titleMatch = p.match(/<h2>(.*?)<\/h2>/);
    const title = titleMatch ? titleMatch[1] : (idx === 0 ? 'Cover & TOC' : 'Part ' + idx);
    console.log(`Part ${idx} [${title}]: ${pCount} page(s) (Halaman ${cur} - ${cur + pCount - 1})`);
    cur += pCount;
});
