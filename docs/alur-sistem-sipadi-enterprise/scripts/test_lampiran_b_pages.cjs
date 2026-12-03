const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const html = fs.readFileSync(htmlPath, 'utf8');

const bStart = html.indexOf('<h1 class="chapter-title">LAMPIRAN B');
const cStart = html.indexOf('<h1 class="chapter-title">LAMPIRAN C');

const styleMatch = html.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

// Let's create a test HTML with ONLY Lampiran B
const bContent = html.substring(bStart, cStart);
const testHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 20px;">${bContent}</body></html>`;

const tmpHtml = path.join(baseDir, 'scripts', 'test_lampiran_b_pages.html');
const tmpPdf = path.join(baseDir, 'scripts', 'test_lampiran_b_pages.pdf');
fs.writeFileSync(tmpHtml, testHtml, 'utf8');

const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpPdf}" --print-to-pdf-no-header file:///${tmpHtml.replace(/\\/g, '/')}`;
execSync(cmd, { stdio: 'ignore' });

const pdfBuf = fs.readFileSync(tmpPdf, 'latin1');
const pageMatches = pdfBuf.match(/\/Type\s*\/Page[^s]/g) || [];
console.log('Lampiran B alone page count:', pageMatches.length);

// Also let's check Lampiran C alone
const dStart = html.indexOf('<h1 class="chapter-title">LAMPIRAN D');
const cContent = html.substring(cStart, dStart);
const testCHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body style="padding: 20px;">${cContent}</body></html>`;
const tmpCHtml = path.join(baseDir, 'scripts', 'test_lampiran_c_pages.html');
const tmpCPdf = path.join(baseDir, 'scripts', 'test_lampiran_c_pages.pdf');
fs.writeFileSync(tmpCHtml, testCHtml, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpCPdf}" --print-to-pdf-no-header file:///${tmpCHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });
const pdfCBuf = fs.readFileSync(tmpCPdf, 'latin1');
console.log('Lampiran C alone page count:', (pdfCBuf.match(/\/Type\s*\/Page[^s]/g) || []).length);
