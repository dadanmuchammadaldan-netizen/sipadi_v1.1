const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

const fullHtml = fs.readFileSync(htmlPath, 'utf8');

// 1. Screenshot TOC (Page 2)
const tocStart = fullHtml.indexOf('<div class="toc-page-container">');
const tocEnd = fullHtml.indexOf('</div>\n</div>\n<h2>BAB 1') + '</div>\n</div>'.length;
const tocSnippet = fullHtml.substring(tocStart, tocEnd);

const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const tocTestHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 20px;">${tocSnippet}</body></html>`;
const tmpTocFile = path.join(baseDir, 'scripts', 'tmp_toc_verify.html');
const outTocFile = path.join(artifactDir, 'verify_toc_page_fixed.png');
fs.writeFileSync(tmpTocFile, tocTestHtml, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1000,1400 --screenshot="${outTocFile}" "file:///${tmpTocFile.replace(/\\/g, '/')}"`, { stdio: 'ignore' });
console.log('Saved TOC screenshot:', outTocFile);

// 2. Screenshot Lampiran C (starts on Page 33)
const cStart = fullHtml.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');
const dStart = fullHtml.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN D');
const cSnippet = fullHtml.substring(cStart + '<div class="chapter-break"></div>'.length, dStart);

const cTestHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 20px;">${cSnippet}</body></html>`;
const tmpCFile = path.join(baseDir, 'scripts', 'tmp_c_verify.html');
const outCFile = path.join(artifactDir, 'verify_page33_lampiran_c.png');
fs.writeFileSync(tmpCFile, cTestHtml, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1000,1200 --screenshot="${outCFile}" "file:///${tmpCFile.replace(/\\/g, '/')}"`, { stdio: 'ignore' });
console.log('Saved Lampiran C (Page 33) screenshot:', outCFile);
