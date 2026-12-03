const fs = require('fs');

const mdPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md';
const content = fs.readFileSync(mdPath, 'utf8');

const checks = [
    { name: 'dinas (case-insensitive)', regex: /\bdinas\b/gi },
    { name: 'Tim Khusus', regex: /Tim Khusus/gi },
    { name: 'Member of ID FOOD', regex: /Member of ID FOOD/gi },
    { name: 'ID FOOD', regex: /ID FOOD/gi }
];

let hasError = false;
checks.forEach(c => {
    const matches = content.match(c.regex);
    if (matches) {
        console.error(`FAILED: Found ${matches.length} occurrences of "${c.name}"`);
        hasError = true;
    } else {
        console.log(`PASSED: Zero occurrences of "${c.name}"`);
    }
});

if (hasError) {
    process.exit(1);
} else {
    console.log("ALL PURITY CHECKS PASSED!");
}
