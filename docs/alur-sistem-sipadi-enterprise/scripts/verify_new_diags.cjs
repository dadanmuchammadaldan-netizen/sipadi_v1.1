const fs = require('fs');
const { execSync } = require('child_process');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const diagrams = [
  '10_alur_aktivitas_aktor_sipadi',
  '11_alur_penambahan_assignment_jabatan',
  '12_alur_rekam_surat_masuk_eksternal'
];

for (const name of diagrams) {
  const svg = fs.readFileSync(`E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams/${name}.svg`, 'utf8');
  const html = `<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>body { background: white; margin: 20px; font-family: Segoe UI, sans-serif; }</style></head>
<body><div style="max-width: 1000px;">${svg}</div></body></html>`;
  const htmlPath = `C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/verify_${name}.html`;
  const pngPath = `C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/verify_${name}.png`;
  fs.writeFileSync(htmlPath, html);
  try {
    execSync(`"${edgePath}" --headless --disable-gpu --user-data-dir="C:\\Users\\ITDEV01\\AppData\\Local\\Temp\\edge_verify_tmp" --screenshot="${pngPath}" --window-size=1200,900 "file:///${htmlPath}"`);
    console.log(`Saved screenshot for ${name}`);
  } catch (e) {
    console.error(`Failed ${name}`, e.message);
  }
}
