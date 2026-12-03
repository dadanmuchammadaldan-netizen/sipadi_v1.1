const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/laporan-audit-bug-sipadi';
const htmlPath = path.join(baseDir, 'printable_audit_report.html');
const outDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const fullHtml = fs.readFileSync(htmlPath, 'utf8');
const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const breaks = fullHtml.split('<div class="page-break"></div>');

breaks.forEach((sectionHtml, idx) => {
    const pageNum = idx + 1;
    let snippet = sectionHtml;
    if (idx === 0) {
        snippet = snippet.substring(snippet.indexOf('<div class="cover-container">'));
    }
    if (idx === breaks.length - 1) {
        snippet = snippet.substring(0, snippet.indexOf('</body>'));
    }

    const testHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 10px 15px;">${snippet}</body></html>`;
    const tmpFile = path.join(baseDir, 'scripts', `tmp_page_${pageNum}.html`);
    const outImg = path.join(outDir, `verify_audit_section_${pageNum}.png`);
    fs.writeFileSync(tmpFile, testHtml, 'utf8');

    try {
        execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1000,1400 --screenshot="${outImg}" "file:///${tmpFile.replace(/\\/g, '/')}"`, { stdio: 'ignore' });
        console.log(`Saved screenshot for Section ${pageNum}: ${outImg}`);
    } catch (e) {
        console.error(`Error section ${pageNum}:`, e.message);
    }
});
