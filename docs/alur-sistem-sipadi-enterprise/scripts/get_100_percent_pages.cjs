const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'printable_enterprise.html'), 'utf8');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const tocItems = [
    { key: 'bab1', regex: /<h2>BAB 1/ },
    { key: 'bab1_4', regex: /<h3>1\.4 Flowchart/ },
    { key: 'bab1_5', regex: /<h3>1\.5 Alur Aktivitas/ },
    { key: 'bab1_6', regex: /<h3>1\.6 Tata Kelola/ },
    { key: 'bab2', regex: /<div class="chapter-break"><\/div><h2>BAB 2/ },
    { key: 'bab2_4', regex: /<h3>2\.4 Kebijakan/ },
    { key: 'bab2_5', regex: /<h3>2\.5 Diagram Resolusi/ },
    { key: 'bab3', regex: /<div class="chapter-break"><\/div><h2>BAB 3/ },
    { key: 'bab3_3', regex: /<h3>3\.3 Perekaman Surat Masuk/ },
    { key: 'bab3_4', regex: /<h3>3\.4 Perekaman Surat Tugas/ },
    { key: 'bab3_5', regex: /<h3>3\.5 Validasi/ },
    { key: 'bab3_6', regex: /<h3>3\.6 Activity Diagram/ },
    { key: 'bab4', regex: /<div class="chapter-break"><\/div><h2>BAB 4/ },
    { key: 'bab4_3', regex: /<h3>4\.3 Tahap 3/ },
    { key: 'bab4_4', regex: /<h3>4\.4 Tahap 4/ },
    { key: 'bab4_5', regex: /<h3>4\.5 Sequence/ },
    { key: 'bab5', regex: /<div class="chapter-break"><\/div><h2>BAB 5/ },
    { key: 'bab5_3', regex: /<h3>5\.3 Rantai/ },
    { key: 'bab5_4', regex: /<h3>5\.4 Flowchart/ },
    { key: 'bab6', regex: /<div class="chapter-break"><\/div><h2>BAB 6/ },
    { key: 'bab6_4', regex: /<h3>6\.4 Flowchart/ },
    { key: 'bab7', regex: /<div class="chapter-break"><\/div><h2>BAB 7/ },
    { key: 'bab7_3', regex: /<h3>7\.3 Pengembalian/ },
    { key: 'bab7_4', regex: /<h3>7\.4 Siklus Status/ },
    { key: 'bab7_5', regex: /<h3>7\.5 Flowchart/ },
    { key: 'bab8', regex: /<div class="chapter-break"><\/div><h2>BAB 8/ },
    { key: 'bab8_4', regex: /DIAGRAM 12: MODEL ENTITY/ },
    { key: 'penutup', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">PENUTUP/ },
    { key: 'lampiran_a', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN A/ },
    { key: 'lampiran_b', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN B/ },
    { key: 'lampiran_c', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN C/ },
    { key: 'lampiran_d', regex: /<div class="chapter-break"><\/div><h1 class="chapter-title">LAMPIRAN D/ }
];

const results = {};
for (let t of tocItems) {
    const idx = html.search(t.regex);
    if (idx === -1) {
        console.warn('Regex not found for', t.key);
        continue;
    }
    const sub = html.substring(0, idx) + '</body></html>';
    const tmpH = path.join(baseDir, 'scripts', `test_item_${t.key}.html`);
    const tmpP = path.join(baseDir, 'scripts', `test_item_${t.key}.pdf`);
    fs.writeFileSync(tmpH, sub, 'utf8');
    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpP}" --print-to-pdf-no-header file:///${tmpH.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    const p = (fs.readFileSync(tmpP, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
    results[t.key] = p + 1;
    fs.unlinkSync(tmpH);
    fs.unlinkSync(tmpP);
}

console.log('100% PRECISE PAGE NUMBERS:');
console.log(JSON.stringify(results, null, 2));
fs.writeFileSync(path.join(baseDir, 'scripts', 'final_precise_pages.json'), JSON.stringify(results, null, 2), 'utf8');
