const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const artifactDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

// We can render pages from the PDF or inspect the HTML elements in Lampiran A
const html = fs.readFileSync(path.join(baseDir, 'printable_enterprise.html'), 'utf8');

// Find all diagrams in Lampiran A (Diagram 13 to 22)
for (let i = 13; i <= 22; i++) {
    const idx = html.indexOf(`DIAGRAM ${i}:`);
    console.log(`Diagram ${i} found at char offset:`, idx);
}
