const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'scripts', 'tmp_iso_b.html'), 'utf8');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

// Let's check the height of B.2 code block and queries
// In CSS:
// .code-container { margin: 10px 0 14px 0; border: 1px solid #1e293b; page-break-inside: avoid; }
// .code-block { padding: 10px 14px; font-size: 8pt; line-height: 1.45; }

// If we adjust padding or margins slightly on .code-container in Lampiran B:
// e.g. padding: 8px 12px; margin: 8px 0 10px 0; line-height: 1.35;
// Let's test if Lampiran B can fit in 3 pages (Page 30, 31, 32) perfectly without any overflow!

let styleMatch = html.match(/<style>([\s\S]*?)<\/style>/);
let style = styleMatch ? styleMatch[1] : '';

// Let's test compact code-container styling
const compactStyle = style + `
    .code-container {
        margin: 6px 0 10px 0 !important;
        page-break-inside: avoid;
    }
    .code-header {
        padding: 3px 10px !important;
        font-size: 7pt !important;
    }
    .code-block {
        padding: 6px 10px !important;
        font-size: 7.5pt !important;
        line-height: 1.35 !important;
    }
    h3 {
        margin-top: 10px !important;
        margin-bottom: 4px !important;
    }
    h4 {
        margin-top: 8px !important;
        margin-bottom: 2px !important;
    }
    p {
        margin-bottom: 6px !important;
    }
    hr {
        margin: 10px 0 !important;
    }
`;

const testHtml = html.replace(/<style>[\s\S]*?<\/style>/, `<style>${compactStyle}</style>`);
fs.writeFileSync(path.join(baseDir, 'scripts', 'test_compact_b.html'), testHtml, 'utf8');

execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --run-all-compositor-stages-before-draw --print-to-pdf="${path.join(baseDir, 'scripts', 'test_compact_b.pdf')}" --print-to-pdf-no-header file:///${path.join(baseDir, 'scripts', 'test_compact_b.html').replace(/\\/g, '/')}`, { stdio: 'ignore' });
const p = (fs.readFileSync(path.join(baseDir, 'scripts', 'test_compact_b.pdf'), 'latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
console.log('Compact Lampiran B page count:', p);
