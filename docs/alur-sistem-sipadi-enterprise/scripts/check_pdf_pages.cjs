const fs = require('fs');

const pdfPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf';
const buf = fs.readFileSync(pdfPath);
const str = buf.toString('latin1');
const matches = str.match(/\/Type\s*\/Page\b/g);
console.log("Page matches count:", matches ? matches.length : 0);

// Look for /Count in Pages object
const countMatches = str.match(/\/Type\s*\/Pages[^>]*\/Count\s+(\d+)/);
if (countMatches) {
    console.log("Pages /Count:", countMatches[1]);
}
