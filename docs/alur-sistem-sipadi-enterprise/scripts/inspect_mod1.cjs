const fs = require('fs');
const svg = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams/02_resolusi_data_era_dokumen.svg', 'utf8');
const idx = svg.indexOf('data-id="Mod1"');
if (idx !== -1) {
    console.log(svg.substring(idx - 100, idx + 800));
} else {
    console.log('Mod1 not found');
}
