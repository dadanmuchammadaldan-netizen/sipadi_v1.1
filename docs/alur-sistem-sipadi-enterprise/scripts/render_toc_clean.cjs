const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

const fullHtml = fs.readFileSync(htmlPath, 'utf8');

// Isolate just the TOC inside a standalone preview
const tocMatch = fullHtml.match(/<div class="toc-page-container">([\s\S]*?)<\/div>\s*<\/div>\s*<\/div>/);

// Better: extract everything between <div class="toc-page-container"> and the closing </div>
const startIdx = fullHtml.indexOf('<div class="toc-page-container">');
const endIdx = fullHtml.indexOf('<!-- BAB 1 -->', startIdx);
// Let's find the closing of toc-page-container
const closeIdx = fullHtml.indexOf('<div class="chapter-break"></div><h2>BAB 1', startIdx);
const tocSnippet = fullHtml.substring(startIdx, closeIdx);

const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const pageHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 20px;">${tocSnippet}</body></html>`;

const tmpFile = path.join(baseDir, 'scripts', 'tmp_toc_clean.html');
const outFile = path.join(artifactDir, 'preview_toc_verified_clean.png');
fs.writeFileSync(tmpFile, pageHtml, 'utf8');

const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=950,1300 --screenshot="${outFile}" file:///${tmpFile.replace(/\\/g, '/')}`;
try {
    execSync(cmd, { stdio: 'ignore' });
    console.log(`Saved screenshot: ${outFile}`);
} catch(e) {
    console.error('Error on TOC screenshot:', e.message);
}
