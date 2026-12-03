const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'scripts', 'test_perfect_compact.html'), 'utf8');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const b1Idx = html.indexOf('<h2>BAB 1');
const sub = html.substring(0, b1Idx) + '</body></html>';
const tmpH = path.join(baseDir, 'scripts', 'test_b1_sub.html');
const tmpP = path.join(baseDir, 'scripts', 'test_b1_sub.pdf');
fs.writeFileSync(tmpH, sub, 'utf8');

execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpP}" --print-to-pdf-no-header file:///${tmpH.replace(/\\/g, '/')}`, { stdio: 'ignore' });
const p = (fs.readFileSync(tmpP, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
console.log('Pages before <h2>BAB 1: ', p);
console.log('Chars between TOC and <h2>BAB 1:');
const tocEnd = html.indexOf('</div>\n</div>', html.indexOf('TOC PLACEHOLDER'));
console.log(JSON.stringify(html.substring(tocEnd, b1Idx)));
