const fs = require('fs');

const fullHtml = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');
const start = fullHtml.indexOf('DIAGRAM 22:');
console.log("start index:", start);
const cardStart = fullHtml.lastIndexOf('<div class="diagram-card">', start);
console.log("cardStart index:", cardStart);
const cardEnd = fullHtml.indexOf('</div>\n            </div>', start) + 25;
console.log("cardEnd index:", cardEnd);
console.log(fullHtml.substring(cardStart, cardStart + 200));
