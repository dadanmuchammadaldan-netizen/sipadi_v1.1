const { execSync } = require('child_process');
const fs = require('fs');

// We can check with a script that uses pdf-to-text or inspect with a small browser script
const htmlPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html';
const content = fs.readFileSync(htmlPath, 'utf8');

// Count how many chapter breaks exist
const breaks = (content.match(/class="chapter-break"/g) || []).length;
console.log("Total chapter-break occurrences:", breaks);

// Let's count how many diagram cards exist
const diagCards = (content.match(/class="diagram-card"/g) || []).length;
console.log("Total diagram-card occurrences:", diagCards);
