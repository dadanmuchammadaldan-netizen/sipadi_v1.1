const fs = require('fs');
const { execSync } = require('child_process');

const htmlPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html';
const html = fs.readFileSync(htmlPath, 'utf8');

// Find all chapters
const chapterMatches = [...html.matchAll(/<h2>(BAB\s+\d+:[^<]+)<\/h2>/gi)];
console.log('Chapters found:');
chapterMatches.forEach(m => console.log(m[1]));

// Also find all sub-babs <h3>
const subMatches = [...html.matchAll(/<h3>(\d+\.\d+[^<]+)<\/h3>/gi)];
console.log('\nSub-chapters found:');
subMatches.forEach(m => console.log(m[1]));
