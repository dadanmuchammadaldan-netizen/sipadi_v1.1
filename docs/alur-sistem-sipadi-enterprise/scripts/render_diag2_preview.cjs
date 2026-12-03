const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const outDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

// We can scroll or create an isolated html snippet for diagram 4
const html = fs.readFileSync(htmlPath, 'utf8');
const cardIdx = html.indexOf('DIAGRAM 4: RESOLUSI DATA DOKUMEN');
const startCard = html.lastIndexOf('<div class="diagram-card">', cardIdx);
const endCard = html.indexOf('</div>\n            </div>', startCard) + 25;
const cardHtml = html.substring(startCard, endCard);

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
${cardHtml}
</body>
</html>`;

fs.writeFileSync(path.join(baseDir, 'scripts', 'test_card_diag2.html'), testHtml, 'utf8');

const edgeCmd = `"${edgePath}" --headless --disable-gpu --screenshot="${path.join(outDir, 'verify_diag2_fixed.png')}" --window-size=1000,800 "file:///${path.join(baseDir, 'scripts', 'test_card_diag2.html').replace(/\\/g, '/')}"`;
execSync(edgeCmd);
console.log('Captured verify_diag2_fixed.png');
