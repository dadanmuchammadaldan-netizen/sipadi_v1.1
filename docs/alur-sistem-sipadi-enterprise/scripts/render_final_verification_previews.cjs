const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const fullHtml = fs.readFileSync(htmlPath, 'utf8');

// We want to verify:
// 1. Cover (Page 1)
// 2. TOC (Page 2)
// 3. Diagram 13 (DFD Level 0) & Diagram 19 (DRD) in Lampiran A
// 4. Lampiran B (Query SQL)
// 5. Lampiran C & D (Health matrix & QnA)

const targets = [
    {
        name: 'verify_final_cover.png',
        html: fullHtml.replace('</body>', '<script>window.onload=()=>{window.scrollTo(0, 0);};</script></body>'),
        width: 1200, height: 1697
    },
    {
        name: 'verify_final_toc.png',
        html: fullHtml.replace('</body>', '<script>window.onload=()=>{const el=document.querySelector(".toc-page-container"); if(el) el.scrollIntoView();};</script></body>'),
        width: 1200, height: 1697
    },
    {
        name: 'verify_final_drd_diagram19.png',
        html: fullHtml.replace('</body>', '<script>window.onload=()=>{const el=document.querySelectorAll(".diagram-card")[18]; if(el) el.scrollIntoView();};</script></body>'),
        width: 1200, height: 1200
    },
    {
        name: 'verify_final_lampiran_b_sql.png',
        html: fullHtml.replace('</body>', '<script>window.onload=()=>{const el=document.querySelector(".code-container"); if(el) el.scrollIntoView();};</script></body>'),
        width: 1200, height: 1200
    },
    {
        name: 'verify_final_lampiran_c_health.png',
        html: fullHtml.replace('</body>', '<script>window.onload=()=>{const el=document.querySelectorAll("table.doc-table")[1]; if(el) el.scrollIntoView();};</script></body>'),
        width: 1200, height: 1200
    }
];

targets.forEach(t => {
    const tmpHtml = path.join(baseDir, 'scripts', `tmp_${t.name}.html`);
    const outPng = path.join(artifactDir, t.name);
    fs.writeFileSync(tmpHtml, t.html, 'utf8');

    const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=${t.width},${t.height} --screenshot="${outPng}" file:///${tmpHtml.replace(/\\/g, '/')}`;
    try {
        execSync(cmd, { stdio: 'ignore' });
        console.log(`Saved screenshot: ${outPng}`);
    } catch(e) {
        console.error('Error taking screenshot for', t.name, e.message);
    }
});
