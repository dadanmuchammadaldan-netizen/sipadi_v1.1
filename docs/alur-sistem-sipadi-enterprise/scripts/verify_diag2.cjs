const fs = require('fs');
const { execSync } = require('child_process');

const svg = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams/02_resolusi_data_era_dokumen.svg', 'utf8');
const html = `<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { background: white; margin: 30px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    .box { width: 1100px; }
  </style>
</head>
<body>
  <div class="box">
    ${svg}
  </div>
</body>
</html>`;

const htmlPath = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/verify_diag2.html';
const pngPath = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/verify_diag2.png';
fs.writeFileSync(htmlPath, html);

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
execSync(`"${edgePath}" --headless --disable-gpu --user-data-dir="C:\\Users\\ITDEV01\\AppData\\Local\\Temp\\edge_verify_tmp" --screenshot="${pngPath}" --window-size=1200,1000 "file:///${htmlPath}"`);
console.log('Verified screenshot saved to', pngPath);
