const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'scripts', 'test_perfect_layout.html'), 'utf8');

const cStart = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');
console.log('cStart in test_perfect_layout.html:', cStart);

console.log('500 chars before cStart:');
console.log(JSON.stringify(html.substring(cStart - 500, cStart)));
