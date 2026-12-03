const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/laporan-audit-bug-sipadi';
const htmlPath = path.join(baseDir, 'printable_audit_report.html');
const outDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const targetPng = path.join(outDir, 'verify_cover_sanghyangseri.png');
const edgeCmd = `"${edgePath}" --headless --disable-gpu --screenshot="${targetPng}" --window-size=1050,1485 "file:///${htmlPath.replace(/\\/g, '/')}"`;

try {
    execSync(edgeCmd);
    const stat = fs.statSync(targetPng);
    console.log('Captured Sang Hyang Seri Cover:', targetPng, stat.size, 'bytes');
} catch (e) {
    console.error('Error capturing preview:', e.message);
}
