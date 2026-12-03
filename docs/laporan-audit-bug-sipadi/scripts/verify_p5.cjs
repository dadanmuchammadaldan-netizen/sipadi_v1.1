const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/laporan-audit-bug-sipadi';
const htmlPath = path.join(baseDir, 'printable_audit_report.html');
const outDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const fullHtml = fs.readFileSync(htmlPath, 'utf8');
const p5Idx = fullHtml.lastIndexOf('<div class="page-break"></div>');
const p5Snippet = fullHtml.substring(p5Idx + '<div class="page-break"></div>'.length, fullHtml.indexOf('</body>'));
const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);

const testHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${styleMatch ? styleMatch[1] : ''}</style></head><body style="padding: 15px;">${p5Snippet}</body></html>`;
const tmpFile = path.join(baseDir, 'scripts', 'tmp_p5_verify.html');
const outImg = path.join(outDir, 'verify_audit_no_signatures.png');
fs.writeFileSync(tmpFile, testHtml, 'utf8');

try {
    execSync(`"${edgePath}" --headless --disable-gpu --window-size=1050,1100 --screenshot="${outImg}" "file:///${tmpFile.replace(/\\/g, '/')}"`);
    console.log('Saved verification screenshot:', outImg);
} catch (e) {
    console.error(e.message);
}
