const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const fullHtml = fs.readFileSync(htmlPath, 'utf8');

// Find Diagram 22
const d22Idx = fullHtml.indexOf('DIAGRAM 22:');
const d22End = fullHtml.indexOf('</div>\n            </div>', d22Idx) + 30;

const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const cardHtml = fullHtml.substring(d22Idx - 150, d22End + 200);

const pageHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 20px;">${cardHtml}</body></html>`;

const tmpFile = path.join(baseDir, 'scripts', 'tmp_d22_test.html');
const outFile = path.join(artifactDir, 'test_d22_browser.png');
fs.writeFileSync(tmpFile, pageHtml, 'utf8');

const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1000,1000 --screenshot="${outFile}" file:///${tmpFile.replace(/\\/g, '/')}`;
execSync(cmd, { stdio: 'ignore' });
console.log('Saved:', outFile);
