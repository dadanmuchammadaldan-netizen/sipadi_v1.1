const fs = require('fs');
const path = require('path');
const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const html = fs.readFileSync(path.join(baseDir, 'printable_enterprise.html'), 'utf8');

const bStart = html.indexOf('<h1 class="chapter-title">LAMPIRAN B');
const cStart = html.indexOf('<h1 class="chapter-title">LAMPIRAN C');
const dStart = html.indexOf('<h1 class="chapter-title">LAMPIRAN D');

console.log('bStart:', bStart, 'cStart:', cStart, 'dStart:', dStart);
const bHtml = html.substring(bStart, cStart);
console.log('Length of Lampiran B HTML:', bHtml.length);

const headings = bHtml.match(/<h[123][^>]*>.*?<\/h[123]>/g);
console.log('Headings in Lampiran B:', headings);

const codeBlocks = bHtml.match(/<div class="code-container">/g);
console.log('Code blocks in Lampiran B:', codeBlocks ? codeBlocks.length : 0);

const tables = bHtml.match(/<table/g);
console.log('Tables in Lampiran B:', tables ? tables.length : 0);

const hrs = bHtml.match(/<hr\/>/g);
console.log('HRs in Lampiran B:', hrs ? hrs.length : 0);

console.log('--- Trailing 500 chars of Lampiran B ---');
console.log(bHtml.substring(bHtml.length - 500));
