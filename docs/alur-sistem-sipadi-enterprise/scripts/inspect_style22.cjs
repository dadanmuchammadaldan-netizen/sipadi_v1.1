const fs = require('fs');

const svg = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams/22_topologi_infrastruktur_sipadi.svg', 'utf8');
const sIdx = svg.indexOf('<style>');
const eIdx = svg.indexOf('</style>', sIdx + 1);
console.log(svg.substring(sIdx, eIdx + 8));
