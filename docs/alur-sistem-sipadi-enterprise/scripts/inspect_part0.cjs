const fs = require('fs');
const html = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');
const body = html.substring(html.indexOf('<body>') + 6, html.indexOf('</body>'));
const parts = body.split('<div class="chapter-break"></div>');
console.log('Total parts in body:', parts.length);
console.log('Part 0 content:\n', parts[0]);
