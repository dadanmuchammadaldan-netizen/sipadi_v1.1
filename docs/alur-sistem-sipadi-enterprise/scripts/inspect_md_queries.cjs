const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const mdPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

let md = fs.readFileSync(mdPath, 'utf8');

// Let's inspect lines 910 to 990 in MD where the queries are
const mdLines = md.split('\n');
console.log('Query lines in MD:');
for (let i = 915; i <= 995; i++) {
    if (mdLines[i]) console.log(`${i+1}: ${mdLines[i].substring(0, 80)}`);
}
