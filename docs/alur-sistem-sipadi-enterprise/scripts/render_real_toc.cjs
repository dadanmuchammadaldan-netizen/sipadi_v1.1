const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

const fullHtml = fs.readFileSync(htmlPath, 'utf8');

const tocStart = fullHtml.indexOf('DAFTAR ISI');
const containerStart = fullHtml.lastIndexOf('<div class="toc-page-container">', tocStart);
const containerEnd = fullHtml.indexOf('<h2>BAB 1', tocStart);
const tocSnippet = fullHtml.substring(containerStart, containerEnd);

const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const tocTestHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 24px; background: white;">${tocSnippet}</body></html>`;
const tmpTocFile = path.join(baseDir, 'scripts', 'tmp_real_toc.html');
const outTocFile = path.join(artifactDir, 'verify_real_toc_final.png');
fs.writeFileSync(tmpTocFile, tocTestHtml, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=950,1350 --screenshot="${outTocFile}" "file:///${tmpTocFile.replace(/\\/g, '/')}"`, { stdio: 'ignore' });
console.log('Saved real TOC screenshot:', outTocFile);
