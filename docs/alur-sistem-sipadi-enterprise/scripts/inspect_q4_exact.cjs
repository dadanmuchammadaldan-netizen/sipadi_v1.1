const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const html = fs.readFileSync(htmlPath, 'utf8');

// Let's create an HTML that measures every element in Lampiran B and C
const testMeasureHtml = `
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 16mm 14mm 16mm 14mm; }
        body { font-family: sans-serif; font-size: 9.5pt; line-height: 1.55; }
        .code-container { margin: 10px 0 14px 0; border: 1px solid #000; page-break-inside: avoid; }
        .code-block { margin: 0; padding: 10px; font-size: 8pt; }
        .chapter-break { page-break-before: always; }
    </style>
</head>
<body>
    <div id="log"></div>
    <script>
        // We will inspect positions
    </script>
</body>
</html>
`;

// Even better: Let's inspect the exact HTML of Query 4 and what comes after Query 4!
const q4Idx = html.indexOf('Query 4:');
const q4End = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');

console.log('q4 snippet length:', q4End - q4Idx);
console.log('q4 snippet:');
console.log(html.substring(q4Idx, q4End + 100));
