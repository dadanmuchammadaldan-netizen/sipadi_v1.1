const fs = require('fs');
const path = require('path');

const tmpDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts';
const part10Html = fs.readFileSync(path.join(tmpDir, 'part_10.html'), 'utf8');

console.log("Part 10 length:", part10Html.length);

// In Part 10, find all headings or hr tags
const sections = part10Html.split('<hr/>');
console.log("Number of sections in Part 10:", sections.length);
sections.forEach((s, idx) => {
    const titleMatch = s.match(/<h3>(.*?)<\/h3>/);
    const diagMatch = s.match(/<div class="diagram-card-title">(.*?)<\/div>/);
    console.log(`Section ${idx}: ${titleMatch ? titleMatch[1] : 'No h3'} | ${diagMatch ? diagMatch[1] : 'No diagram'}`);
});
