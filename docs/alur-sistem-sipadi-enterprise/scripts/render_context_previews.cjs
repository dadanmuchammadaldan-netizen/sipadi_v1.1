const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const outDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const html = fs.readFileSync(htmlPath, 'utf8');

function captureSnippet(marker, outName) {
    const idx = html.indexOf(marker);
    if (idx === -1) {
        console.log('Marker not found:', marker);
        return;
    }
    const start = Math.max(0, html.lastIndexOf('<div class="diagram-card">', idx) - 300);
    const end = Math.min(html.length, html.indexOf('</div>\n            </div>', idx) + 300);
    const snippet = html.substring(start, end);

    const testHtml = `<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body { font-family: 'Segoe UI', Arial, sans-serif; background: #fff; padding: 20px; }
${html.slice(html.indexOf('<style>'), html.indexOf('</style>') + 8)}
</style>
</head>
<body>
${snippet}
</body>
</html>`;

    const tmpFile = path.join(baseDir, 'scripts', `tmp_${outName}.html`);
    fs.writeFileSync(tmpFile, testHtml, 'utf8');
    const edgeCmd = `"${edgePath}" --headless --disable-gpu --screenshot="${path.join(outDir, outName)}" --window-size=1100,900 "file:///${tmpFile.replace(/\\/g, '/')}"`;
    try {
        execSync(edgeCmd);
        console.log('Captured', outName);
    } catch (e) {
        console.error(e);
    }
}

captureSnippet('DIAGRAM 2: ALUR AKTIVITAS', 'preview_diag2_actor.png');
captureSnippet('DIAGRAM 4: RESOLUSI DATA DOKUMEN', 'preview_diag4_resolusi.png');
captureSnippet('DIAGRAM 5: ALUR PEREKAMAN SURAT MASUK', 'preview_diag5_surat_masuk.png');
