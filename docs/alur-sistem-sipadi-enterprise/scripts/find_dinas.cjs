const fs = require('fs');

const mdPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md';
const content = fs.readFileSync(mdPath, 'utf8');

const lines = content.split('\n');
lines.forEach((l, idx) => {
    if (/\bdinas\b/i.test(l)) {
        console.log(`Line ${idx + 1}: ${l}`);
    }
});
