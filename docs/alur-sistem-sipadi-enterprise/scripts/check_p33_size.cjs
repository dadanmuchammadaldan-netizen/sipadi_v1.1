const fs = require('fs');
const pdfPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/test_p33_only.pdf';
if (fs.existsSync(pdfPath)) {
    const buf = fs.readFileSync(pdfPath, 'latin1');
    console.log('File size:', fs.statSync(pdfPath).size);
    console.log('Pages:', (buf.match(/\/Type\s*\/Page[^s]/g) || []).length);
} else {
    console.log('File does not exist');
}
