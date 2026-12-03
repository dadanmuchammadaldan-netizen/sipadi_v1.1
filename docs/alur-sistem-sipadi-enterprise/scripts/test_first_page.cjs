const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const testHtml = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts/test_page_first.html';
const testPdf = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts/test_page_first.pdf';

const html = `
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page {
        size: A4 portrait;
        margin: 18mm 14mm;
    }
    @page :first {
        margin: 0;
    }
    body { margin: 0; padding: 0; font-family: sans-serif; }
    .cover {
        width: 100vw;
        height: 100vh;
        background: #005fa3;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        page-break-after: always;
    }
    .page2 {
        padding: 20px;
    }
</style>
</head>
<body>
    <div class="cover"><h1>COVER PAGE FULL BLEED</h1></div>
    <div class="page2"><h1>PAGE 2 WITH MARGINS</h1></div>
</body>
</html>
`;

fs.writeFileSync(testHtml, html, 'utf8');
execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${testPdf}" --print-to-pdf-no-header file:///${testHtml.replace(/\\/g, '/')}`, { stdio: 'ignore' });

const content = fs.readFileSync(testPdf, 'latin1');
const pCount = (content.match(/\/Type\s*\/Page[^s]/g) || []).length;
console.log('test_page_first page count:', pCount);
