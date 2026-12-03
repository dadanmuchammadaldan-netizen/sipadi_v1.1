const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const tmpDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts';

// Let's inspect the parts we generated earlier to see where subheadings land.
// Or we can inject a script into each part that measures clientRects relative to 986px page height!
const html = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');
const parts = html.split('<div class="chapter-break"></div>');

// Let's check part 1 to 8:
// For each part, which sub-headings are on page 1 vs page 2 of that part?
console.log('Testing sub-headings inside parts...');
for (let idx = 1; idx <= 8; idx++) {
    const p = parts[idx];
    const subMatches = [...p.matchAll(/<h3>(\d+\.\d+[^<]+)<\/h3>/gi)].map(m => m[1]);
    console.log(`Part ${idx}:`, subMatches);
}
