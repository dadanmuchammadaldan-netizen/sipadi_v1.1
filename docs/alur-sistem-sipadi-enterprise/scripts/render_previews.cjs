const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const outDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

console.log('Rendering screenshots of printable_enterprise.html...');
const edgeCmd = `"${edgePath}" --headless --disable-gpu --screenshot="${path.join(outDir, 'preview_page1_header.png')}" --window-size=1200,1200 "file:///${htmlPath.replace(/\\/g, '/')}"`;
try {
    execSync(edgeCmd);
    console.log('Captured preview_page1_header.png');
} catch (e) {
    console.error(e);
}
