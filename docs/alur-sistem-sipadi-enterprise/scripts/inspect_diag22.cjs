const fs = require('fs');

const html = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');
const idx = html.indexOf('DIAGRAM 22:');
if (idx !== -1) {
    console.log(html.substring(idx - 100, idx + 1000));
} else {
    console.log('DIAGRAM 22 not found!');
}
