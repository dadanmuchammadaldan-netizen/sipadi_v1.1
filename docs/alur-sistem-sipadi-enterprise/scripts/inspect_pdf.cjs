const fs = require('fs');
const { execSync } = require('child_process');

// Let's check how many pages the PDF has using pdf-lib or edge
const pdfPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf';
const buf = fs.readFileSync(pdfPath);
console.log('PDF File size:', buf.length);

// Count /Type /Page in uncompressed or check PDF streams
let pageMarkers = 0;
const str = buf.toString('latin1');
const matches = str.match(/\/Type\s*\/Page\b/g);
console.log('Page objects found:', matches ? matches.length : 'none');
