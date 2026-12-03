const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const fullHtml = fs.readFileSync(path.join(baseDir, 'scripts', 'test_perfect_compact.html'), 'utf8');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const tocTargets = [
    { key: 'bab1', regex: /<h2>BAB 1/ },
    { key: 'bab1_4', regex: /<h3>1\.4 Flowchart/ },
    { key: 'bab1_5', regex: /<h3>1\.5 Alur Aktivitas/ },
    { key: 'bab1_6', regex: /<h3>1\.6 Tata Kelola/ },
    { key: 'bab2', regex: /<h2>BAB 2/ },
    { key: 'bab2_4', regex: /<h3>2\.4 Kebijakan/ },
    { key: 'bab2_5', regex: /<h3>2\.5 Diagram Resolusi/ },
    { key: 'bab3', regex: /<h2>BAB 3/ },
    { key: 'bab3_3', regex: /<h3>3\.3 Perekaman Surat Masuk/ },
    { key: 'bab3_4', regex: /<h3>3\.4 Perekaman Surat Tugas/ },
    { key: 'bab3_5', regex: /<h3>3\.5 Validasi/ },
    { key: 'bab3_6', regex: /<h3>3\.6 Activity Diagram/ },
    { key: 'bab4', regex: /<h2>BAB 4/ },
    { key: 'bab4_3', regex: /<h3>4\.3 Tahap 3/ },
    { key: 'bab4_4', regex: /<h3>4\.4 Tahap 4/ },
    { key: 'bab4_5', regex: /<h3>4\.5 Sequence/ },
    { key: 'bab5', regex: /<h2>BAB 5/ },
    { key: 'bab5_3', regex: /<h3>5\.3 Rantai/ },
    { key: 'bab5_4', regex: /<h3>5\.4 Flowchart/ },
    { key: 'bab6', regex: /<h2>BAB 6/ },
    { key: 'bab6_4', regex: /<h3>6\.4 Flowchart/ },
    { key: 'bab7', regex: /<h2>BAB 7/ },
    { key: 'bab7_3', regex: /<h3>7\.3 Pengembalian/ },
    { key: 'bab7_4', regex: /<h3>7\.4 Siklus Status/ },
    { key: 'bab7_5', regex: /<h3>7\.5 Flowchart/ },
    { key: 'bab8', regex: /<h2>BAB 8/ },
    { key: 'bab8_4', regex: /<h3>8\.4 Entity Relationship/ },
    { key: 'penutup', regex: /<h1 class="chapter-title">PENUTUP/ },
    { key: 'lampiran_a', regex: /<h1 class="chapter-title">LAMPIRAN A/ },
    { key: 'lampiran_b', regex: /<h1 class="chapter-title">LAMPIRAN B/ },
    { key: 'lampiran_c', regex: /<h1 class="chapter-title">LAMPIRAN C/ },
    { key: 'lampiran_d', regex: /<h1 class="chapter-title">LAMPIRAN D/ }
];

const exactMap = {};
for (let t of tocTargets) {
    const match = fullHtml.search(t.regex);
    if (match === -1) {
        console.warn('NOT FOUND:', t.key);
        continue;
    }
    const sub = fullHtml.substring(0, match) + '</body></html>';
    const tmpH = path.join(baseDir, 'scripts', `tmp_toc_${t.key}.html`);
    const tmpP = path.join(baseDir, 'scripts', `tmp_toc_${t.key}.pdf`);
    fs.writeFileSync(tmpH, sub, 'utf8');
    execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${tmpP}" --print-to-pdf-no-header file:///${tmpH.replace(/\\/g, '/')}`, { stdio: 'ignore' });
    const p = (fs.readFileSync(tmpP, 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
    exactMap[t.key] = p + 1;
    fs.unlinkSync(tmpH);
    fs.unlinkSync(tmpP);
}

console.log('EXACT PAGE MAP FOR TOC:');
console.log(JSON.stringify(exactMap, null, 2));
fs.writeFileSync(path.join(baseDir, 'scripts', 'exact_page_map_final.json'), JSON.stringify(exactMap, null, 2), 'utf8');
