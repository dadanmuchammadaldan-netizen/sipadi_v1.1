const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const html = fs.readFileSync(htmlPath, 'utf8');

// Look at the snippet before Lampiran C
const cHeadingIdx = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');
console.log('cHeadingIdx:', cHeadingIdx);

// Take 1: Up to just before the <hr/> before Lampiran C
const hrBeforeCIdx = html.lastIndexOf('<hr/>', cHeadingIdx);
console.log('hrBeforeCIdx:', hrBeforeCIdx);

// Let's test two variations:
// Var A: Cut right BEFORE the <hr/> preceding Lampiran C
const htmlBeforeHr = html.substring(0, hrBeforeCIdx) + '</body></html>';
const pdfA = path.join(baseDir, 'scripts', 'test_before_hr.pdf');
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_before_hr.html'), htmlBeforeHr, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfA}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_before_hr.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const pagesA = (fs.readFileSync(pdfA, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;

// Var B: Cut right AFTER the <hr/> preceding Lampiran C (but before the chapter-break)
const htmlAfterHr = html.substring(0, cHeadingIdx) + '</body></html>';
const pdfB = path.join(baseDir, 'scripts', 'test_after_hr.pdf');
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_after_hr.html'), htmlAfterHr, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfB}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_after_hr.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const pagesB = (fs.readFileSync(pdfB, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;

// Var C: Cut right AFTER the chapter-break of Lampiran C (Lampiran C heading only)
const htmlWithCHeading = html.substring(0, cHeadingIdx + 150) + '</body></html>';
const pdfC = path.join(baseDir, 'scripts', 'test_with_c_heading.pdf');
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_with_c_heading.html'), htmlWithCHeading, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${pdfC}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_with_c_heading.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const pagesC = (fs.readFileSync(pdfC, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;

console.log('Pages BEFORE <hr/>:', pagesA);
console.log('Pages AFTER <hr/> (before chapter break):', pagesB);
console.log('Pages WITH Lampiran C heading:', pagesC);
