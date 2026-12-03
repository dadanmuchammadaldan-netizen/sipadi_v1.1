const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

const html = fs.readFileSync(htmlPath, 'utf8');

const matches = [];
const regex = /(<hr\/>\s*<div class="chapter-break">|<div class="chapter-break">\s*<hr\/>)/g;
let m;
while ((m = regex.exec(html)) !== null) {
    const context = html.substring(Math.max(0, m.index - 50), Math.min(html.length, m.index + 100));
    matches.push({ index: m.index, match: m[0], context: context.replace(/\n/g, ' ') });
}

console.log('Matches of <hr/> adjacent to <div class="chapter-break">:', matches.length);
console.log(JSON.stringify(matches, null, 2));
