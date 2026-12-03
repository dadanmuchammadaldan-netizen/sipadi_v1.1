const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'scripts', 'test_perfect_layout.html'), 'utf8');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const bStart = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN B');
const cStart = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');

const bHtml = html.substring(bStart, cStart);

// Let's inspect each sub-element of Lampiran B
// 1. Heading & intro: ~300 chars
// 2. B.1 Formula: ~1000 chars (4 code containers)
// 3. B.2 Dual engine: ~1200 chars (1 long code container)
// 4. B.3 Query 1: ~700 chars
// 5. B.3 Query 2: ~700 chars
// 6. B.3 Query 3: ~800 chars
// 7. B.3 Query 4: ~800 chars

console.log('Lampiran B total length:', bHtml.length);

// Let's test how many pages Lampiran B takes by itself:
const styleMatch = html.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const isolatedBHtml = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${style}</style></head><body><div class="chapter-break"></div>${bHtml}</body></html>`;
fs.writeFileSync(path.join(baseDir, 'scripts', 'tmp_iso_b.html'), isolatedBHtml, 'utf8');

execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${path.join(baseDir, 'scripts', 'tmp_iso_b.pdf')}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'tmp_iso_b.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const bPages = (fs.readFileSync(path.join(baseDir, 'scripts', 'tmp_iso_b.pdf'), 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
console.log('Isolated Lampiran B page count:', bPages);
