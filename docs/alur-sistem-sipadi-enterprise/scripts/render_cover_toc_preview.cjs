const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const outDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const html = fs.readFileSync(htmlPath, 'utf8');

// Cover page isolated
const coverIdx = html.indexOf('<div class="canva-cover-page">');
const endCoverIdx = html.indexOf('</div>\n</div>\n', coverIdx) + 16;
const coverSnippet = html.substring(coverIdx, endCoverIdx);

const coverHtml = `<!DOCTYPE html><html><head><meta charset="utf-8">
<style>
@page { size: A4 portrait; margin: 0; }
body { margin: 0; padding: 0; font-family: 'Segoe UI', Arial, sans-serif; }
${html.slice(html.indexOf('<style>'), html.indexOf('</style>') + 8)}
</style>
</head><body>${coverSnippet}</body></html>`;

fs.writeFileSync(path.join(baseDir, 'scripts', 'test_cover.html'), coverHtml, 'utf8');

// TOC page isolated
const tocIdx = html.indexOf('<div class="toc-page-container">');
const endTocIdx = html.indexOf('</div>\n</div>\n', tocIdx) + 16;
const tocSnippet = html.substring(tocIdx, endTocIdx);

const tocHtml = `<!DOCTYPE html><html><head><meta charset="utf-8">
<style>
@page { size: A4 portrait; margin: 18mm 14mm 18mm 14mm; }
body { margin: 0; padding: 0; font-family: 'Segoe UI', Arial, sans-serif; }
${html.slice(html.indexOf('<style>'), html.indexOf('</style>') + 8)}
</style>
</head><body>${tocSnippet}</body></html>`;

fs.writeFileSync(path.join(baseDir, 'scripts', 'test_toc.html'), tocHtml, 'utf8');

try {
    execSync(`"${edgePath}" --headless --disable-gpu --screenshot="${path.join(outDir, 'verify_cover_restored.png')}" --window-size=1000,1400 "file:///${path.join(baseDir, 'scripts', 'test_cover.html').replace(/\\/g, '/')}"`);
    console.log('Captured verify_cover_restored.png');
} catch (e) {
    console.error('Error cover screenshot:', e);
}

try {
    execSync(`"${edgePath}" --headless --disable-gpu --screenshot="${path.join(outDir, 'verify_toc_restored.png')}" --window-size=1000,1400 "file:///${path.join(baseDir, 'scripts', 'test_toc.html').replace(/\\/g, '/')}"`);
    console.log('Captured verify_toc_restored.png');
} catch (e) {
    console.error('Error TOC screenshot:', e);
}
