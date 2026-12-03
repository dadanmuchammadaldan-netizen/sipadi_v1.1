const { execSync } = require('child_process');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const pdfPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf');

for (let p of [32, 33, 34]) {
    const outFile = path.join(artifactDir, `test_pdf_page_${p}.png`);
    const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1000,1400 --screenshot="${outFile}" "file:///${pdfPath.replace(/\\/g, '/')}#page=${p}"`;
    try {
        execSync(cmd, { stdio: 'ignore' });
        console.log(`Page ${p} captured`);
    } catch(e) {
        console.error(`Page ${p} failed:`, e.message);
    }
}
