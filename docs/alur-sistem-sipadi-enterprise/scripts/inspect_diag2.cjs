const fs = require('fs');

const file = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams/02_resolusi_data_era_dokumen.svg';
const content = fs.readFileSync(file, 'utf8');

const idx = content.indexOf('flowchart-Mod1');
if (idx !== -1) {
    console.log(content.substring(idx, idx + 1000));
}
