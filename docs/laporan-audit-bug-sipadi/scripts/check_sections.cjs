const fs = require('fs');
const content = fs.readFileSync('docs/laporan-audit-bug-sipadi/printable_audit_report.html', 'utf8');
const breaks = content.split('<div class="page-break"></div>');
console.log('Sections count:', breaks.length);
breaks.forEach((b, i) => {
    const h = b.match(/<h[12][^>]*>(.*?)<\/h[12]>/);
    console.log((i + 1) + ': ' + (h ? h[1].replace(/<[^>]+>/g, '') : 'Cover'));
});
