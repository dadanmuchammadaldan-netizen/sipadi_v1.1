const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const html = fs.readFileSync(htmlPath, 'utf8');

// Query 3 index
const q3Idx = html.indexOf('Query 3:');
// Query 4 index
const q4Idx = html.indexOf('Query 4:');
// Query 4 code block end
const q4CodeEnd = html.indexOf('</code></pre></div>', q4Idx) + '</code></pre></div>'.length;

// Let's test cut right before Query 4
const htmlBeforeQ4 = html.substring(0, q4Idx) + '</body></html>';
const pdfBeforeQ4 = path.join(baseDir, 'scripts', 'test_before_q4.pdf');
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_before_q4.html'), htmlBeforeQ4, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfBeforeQ4}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_before_q4.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const pagesBeforeQ4 = (fs.readFileSync(pdfBeforeQ4, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;

// Let's test cut right after Query 4 heading (before Query 4 code)
const q4CodeStart = html.indexOf('<div class="code-container">', q4Idx);
const htmlAfterQ4Heading = html.substring(0, q4CodeStart) + '</body></html>';
const pdfAfterQ4Heading = path.join(baseDir, 'scripts', 'test_after_q4_h.pdf');
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_after_q4_h.html'), htmlAfterQ4Heading, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfAfterQ4Heading}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_after_q4_h.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const pagesAfterQ4Heading = (fs.readFileSync(pdfAfterQ4Heading, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;

// Let's test cut right after Query 4 code
const htmlAfterQ4Code = html.substring(0, q4CodeEnd) + '</body></html>';
const pdfAfterQ4Code = path.join(baseDir, 'scripts', 'test_after_q4_code.pdf');
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_after_q4_code.html'), htmlAfterQ4Code, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfAfterQ4Code}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_after_q4_code.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const pagesAfterQ4Code = (fs.readFileSync(pdfAfterQ4Code, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;

console.log('Pages BEFORE Query 4:', pagesBeforeQ4);
console.log('Pages AFTER Query 4 heading:', pagesAfterQ4Heading);
console.log('Pages AFTER Query 4 code:', pagesAfterQ4Code);
