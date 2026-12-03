const fs = require('fs');
const path = require('path');

const mdPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md';
const md = fs.readFileSync(mdPath, 'utf8');

const lines = md.split('\n');
const h4Lines = [];
lines.forEach((l, idx) => {
    if (l.trim().startsWith('####')) {
        h4Lines.push({ line: idx + 1, text: l.trim() });
    }
});

console.log('Found #### lines:', h4Lines.length);
console.log(JSON.stringify(h4Lines, null, 2));
