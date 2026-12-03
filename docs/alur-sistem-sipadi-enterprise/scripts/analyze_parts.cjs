const fs = require('fs');

const html = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');

// Split HTML by <div class="chapter-break"></div>
const parts = html.split('<div class="chapter-break"></div>');
console.log('Total chapter parts:', parts.length);
parts.forEach((p, idx) => {
    const titleMatch = p.match(/<h2>(.*?)<\/h2>/);
    const title = titleMatch ? titleMatch[1] : (idx === 0 ? 'Cover & TOC' : 'Part ' + idx);
    const diagCount = (p.match(/class="diagram-card"/g) || []).length;
    const tableCount = (p.match(/<table/g) || []).length;
    const pCount = (p.match(/<p>/g) || []).length;
    console.log(`Part ${idx}: "${title}" | Length: ${p.length} chars | Diags: ${diagCount} | Tables: ${tableCount} | Paras: ${pCount}`);
});
