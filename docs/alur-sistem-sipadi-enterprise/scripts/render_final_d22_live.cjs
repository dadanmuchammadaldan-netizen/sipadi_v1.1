const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

const fullHtml = fs.readFileSync(htmlPath, 'utf8');

const start = fullHtml.indexOf('DIAGRAM 22:');
const cardStart = fullHtml.lastIndexOf('<div class="diagram-card">', start);
const svgEnd = fullHtml.indexOf('</svg>', start);
const cardEnd = fullHtml.indexOf('</div>', fullHtml.indexOf('</div>', svgEnd + 6) + 6) + 6;

const snippet = fullHtml.substring(cardStart, cardEnd);

const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const testHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 20px;">${snippet}</body></html>`;

const tmpFile = path.join(baseDir, 'scripts', 'tmp_final_d22_check.html');
const outFile = path.join(artifactDir, 'verify_final_d22_live.png');
fs.writeFileSync(tmpFile, testHtml, 'utf8');

const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1000,1050 --screenshot="${outFile}" file:///${tmpFile.replace(/\\/g, '/')}`;
execSync(cmd, { stdio: 'ignore' });
console.log('Saved:', outFile);
