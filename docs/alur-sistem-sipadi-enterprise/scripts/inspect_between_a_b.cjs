const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

const html = fs.readFileSync(htmlPath, 'utf8');

const d22Idx = html.indexOf('DIAGRAM 22:');
const d22End = html.indexOf('</div>\n                </div>', d22Idx) + '</div>\n                </div>'.length;
const bHeadingIdx = html.indexOf('<div class="chapter-break"></div><h1 class="chapter-title">LAMPIRAN B');

console.log('--- BETWEEN Diagram 22 and Lampiran B ---');
console.log(JSON.stringify(html.substring(d22End, bHeadingIdx)));
