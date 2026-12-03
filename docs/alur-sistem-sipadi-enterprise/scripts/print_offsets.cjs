const fs = require('fs');

const offsets = JSON.parse(fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/heading_offsets.json', 'utf8'));

// Print all headings and their offsets
offsets.forEach(h => {
    console.log(`${h.tag} | ${h.text.substring(0, 45).padEnd(45)} | offsetTop: ${h.offsetTop}`);
});
