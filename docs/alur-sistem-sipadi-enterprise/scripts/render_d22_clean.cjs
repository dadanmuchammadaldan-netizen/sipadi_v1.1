const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const diagramsDir = path.join(baseDir, 'diagrams');

const fullHtml = fs.readFileSync(path.join(baseDir, 'printable_enterprise.html'), 'utf8');
const styleMatch = fullHtml.match(/<style>([\s\S]*?)<\/style>/);
const style = styleMatch ? styleMatch[1] : '';

const svg22 = fs.readFileSync(path.join(diagramsDir, '22_topologi_infrastruktur_sipadi.svg'), 'utf8');

const testHtml = `
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>${style}</style>
</head>
<body style="padding: 20px;">
    <div class="diagram-card">
        <div class="diagram-card-header">
            <div class="diagram-card-title">DIAGRAM 22: TOPOLOGI INFRASTRUKTUR & DEPLOYMENT ENVIRONMENT SIPADI</div>
            <div class="diagram-card-badge">ARSITEKTUR SIPADI</div>
        </div>
        <div class="diagram-card-body">
            ${svg22}
        </div>
    </div>
</body>
</html>
`;

const tmpFile = path.join(baseDir, 'scripts', 'tmp_d22_clean.html');
const outFile = path.join(artifactDir, 'verify_d22_fixed.png');
fs.writeFileSync(tmpFile, testHtml, 'utf8');

const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1000,1000 --screenshot="${outFile}" file:///${tmpFile.replace(/\\/g, '/')}`;
try {
    execSync(cmd, { stdio: 'ignore' });
    console.log('Saved:', outFile);
} catch(e) {
    console.error(e);
}
