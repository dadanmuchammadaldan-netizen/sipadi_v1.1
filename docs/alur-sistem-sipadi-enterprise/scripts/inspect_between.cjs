const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

const html = fs.readFileSync(htmlPath, 'utf8');

const q4Idx = html.indexOf('Query 4:');
const q4CodeEnd = html.indexOf('</code></pre></div>', q4Idx) + '</code></pre></div>'.length;
const cHeadingIdx = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN C');

console.log('--- BETWEEN q4CodeEnd and cHeadingIdx ---');
console.log(JSON.stringify(html.substring(q4CodeEnd, cHeadingIdx)));
