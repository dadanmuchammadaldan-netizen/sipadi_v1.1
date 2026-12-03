const fs = require('fs');
const md = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md', 'utf8');
const lines = md.split('\n');
let block = 0;
for (let i = 0; i < lines.length; i++) {
    if (lines[i].includes('```mermaid')) {
        block++;
        console.log(`Block ${block}: line ${i} | Above: "${lines[i-2] ? lines[i-2].trim() : ''}" | "${lines[i-1] ? lines[i-1].trim() : ''}"`);
    }
}
