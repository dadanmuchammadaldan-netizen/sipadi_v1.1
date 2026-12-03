const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

let html = fs.readFileSync(path.join(baseDir, 'printable_enterprise.html'), 'utf8');
html = html.replace(/<hr\/>\s*(<div class="chapter-break">)/g, '$1');

// Find Query 4
const q4Idx = html.indexOf('Query 4:');
const q4CodeEnd = html.indexOf('</code></pre></div>', q4Idx) + '</code></pre></div>'.length;
const cHeadingIdx = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');

console.log('Snippet length between q4CodeEnd and cHeadingIdx:', cHeadingIdx - q4CodeEnd);
console.log('Snippet between q4CodeEnd and cHeadingIdx:');
console.log(JSON.stringify(html.substring(q4CodeEnd, cHeadingIdx)));

// Let's test cut at q4CodeEnd
const sub1 = html.substring(0, q4CodeEnd) + '</body></html>';
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_sub1.html'), sub1, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${path.join(baseDir, 'scripts', 'test_sub1.pdf')}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_sub1.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const p1 = (fs.readFileSync(path.join(baseDir, 'scripts', 'test_sub1.pdf'), 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
console.log('Pages up to q4CodeEnd:', p1);

// Let's test cut at cHeadingIdx
const sub2 = html.substring(0, cHeadingIdx) + '</body></html>';
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_sub2.html'), sub2, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${path.join(baseDir, 'scripts', 'test_sub2.pdf')}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_sub2.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const p2 = (fs.readFileSync(path.join(baseDir, 'scripts', 'test_sub2.pdf'), 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
console.log('Pages up to cHeadingIdx:', p2);
