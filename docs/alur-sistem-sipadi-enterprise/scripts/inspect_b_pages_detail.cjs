const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'scripts', 'tmp_iso_b.html'), 'utf8');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

// Let's test cut points inside tmp_iso_b.html
const cutPoints = [
    { name: 'After Title & Intro', target: '<h3>B.1' },
    { name: 'After B.1 (Formula)', target: '<h3>B.2' },
    { name: 'After B.2 (Dual Engine)', target: '<h3>B.3' },
    { name: 'After Query 1', target: '<h4>Query 2' },
    { name: 'After Query 2', target: '<h4>Query 3' },
    { name: 'After Query 3', target: '<h4>Query 4' },
    { name: 'After Query 4', target: '</body>' }
];

const results = [];
for (let cp of cutPoints) {
    const idx = html.indexOf(cp.target);
    if (idx === -1) {
        console.log('Target not found:', cp.target);
        continue;
    }
    const sub = html.substring(0, idx) + '</body></html>';
    const tmpH = path.join(baseDir, 'scripts', 'tmp_cut.html');
    const tmpP = path.join(baseDir, 'scripts', 'tmp_cut.pdf');
    fs.writeFileSync(tmpH, sub, 'utf8');
    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpP}" --print-to-pdf-no-header file:///${tmpH.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    const p = (fs.readFileSync(tmpP, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
    results.push({ name: cp.name, pages: p });
    fs.unlinkSync(tmpH);
    fs.unlinkSync(tmpP);
}

console.table(results);
