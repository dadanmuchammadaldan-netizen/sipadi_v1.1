const fs = require('fs');

function checkFile(p) {
    const text = fs.readFileSync(p, 'utf8');
    const holdingCount = (text.match(/HOLDING|Member of ID FOOD/gi) || []).length;
    const naskahDinasCount = (text.match(/naskah dinas/gi) || []).length;
    const mathCount = (text.match(/\$[>_a-zA-Z0-9]/g) || []).length;
    console.log(p);
    console.log(`  -> HOLDING/ID FOOD count: ${holdingCount}`);
    console.log(`  -> 'naskah dinas' count: ${naskahDinasCount}`);
    console.log(`  -> Math dollar count: ${mathCount}`);
}

checkFile('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');
checkFile('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html');
