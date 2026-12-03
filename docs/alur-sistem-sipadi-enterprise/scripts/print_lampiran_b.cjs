const fs = require('fs');
const path = require('path');
const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'printable_enterprise.html'), 'utf8');

const bStart = html.indexOf('<h1 class="chapter-title">LAMPIRAN B');
const cStart = html.indexOf('<h1 class="chapter-title">LAMPIRAN C');

const bHtml = html.substring(bStart, cStart);
console.log(bHtml);
