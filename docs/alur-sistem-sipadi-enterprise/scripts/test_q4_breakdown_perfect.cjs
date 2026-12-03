const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'scripts', 'test_perfect_layout.html'), 'utf8');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const q4Idx = html.indexOf('Query 4:');
const q4CodeStart = html.indexOf('<div class="code-container">', q4Idx);
const q4CodeEnd = html.indexOf('</code></pre></div>', q4Idx) + '</code></pre></div>'.length;

function getPages(cutoff) {
    const sub = html.substring(0, cutoff) + '</body></html>';
    const tmpH = path.join(baseDir, 'scripts', 'tmp_q4_t.html');
    const tmpP = path.join(baseDir, 'scripts', 'tmp_q4_t.pdf');
    fs.writeFileSync(tmpH, sub, 'utf8');
    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpP}" --print-to-pdf-no-header file:///${tmpH.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    const p = (fs.readFileSync(tmpP, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
    fs.unlinkSync(tmpH);
    fs.unlinkSync(tmpP);
    return p;
}

console.log('Pages before Query 4 heading:', getPages(q4Idx));
console.log('Pages before Query 4 code block:', getPages(q4CodeStart));
console.log('Pages right after Query 4 code block:', getPages(q4CodeEnd));
console.log('Pages after Query 4 with trailing whitespace stripped:', getPages(q4CodeEnd));
