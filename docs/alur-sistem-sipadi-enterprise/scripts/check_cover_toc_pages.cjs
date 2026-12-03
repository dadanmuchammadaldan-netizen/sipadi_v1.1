const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const html = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');

// Check the style and parts
const styleMatch = html.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const tmpDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts';

// Let's test the Cover and TOC separately!
const coverMatch = html.match(/<div class="executive-cover">[\s\S]*?<\/div>\s*<\/div>/);
const tocMatch = html.match(/<div class="toc-page-container">[\s\S]*?<\/div>\s*<\/div>/);

function printFragment(name, fragment) {
    const tmpHtml = path.join(tmpDir, `${name}.html`);
    const tmpPdf = path.join(tmpDir, `${name}.pdf`);
    fs.writeFileSync(tmpHtml, `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body>${fragment}</body></html>`, 'utf8');
    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    const content = fs.readFileSync(tmpPdf, 'latin1');
    const pCount = (content.match(/\/Type\s*\/Page[^s]/g) || []).length;
    console.log(`${name}: ${pCount} page(s)`);
}

printFragment('check_cover', coverMatch ? coverMatch[0] : '');
printFragment('check_toc', tocMatch ? tocMatch[0] : '');
