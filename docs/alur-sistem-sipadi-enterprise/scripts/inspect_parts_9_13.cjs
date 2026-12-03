const fs = require('fs');
const path = require('path');
const tmpDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts';
for (let i = 8; i <= 13; i++) {
    const f = path.join(tmpDir, `part_${i}.html`);
    if (fs.existsSync(f)) {
        const h = fs.readFileSync(f, 'utf8');
        const heading = h.match(/<h[12][^>]*>(.*?)<\/h[12]>/);
        console.log(`part_${i}:`, heading ? heading[1] : 'no heading', 'length:', h.length);
    }
}
