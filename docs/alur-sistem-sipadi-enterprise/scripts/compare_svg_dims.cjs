const fs = require('fs');
const path = require('path');

const dirs = [
  'E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams',
  'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams'
];

dirs.forEach(d => {
  console.log('--- DIR:', d);
  if (!fs.existsSync(d)) return;
  fs.readdirSync(d).filter(f => f.endsWith('.svg')).forEach(f => {
    const content = fs.readFileSync(path.join(d, f), 'utf8');
    const vb = content.match(/viewBox="([^"]*)"/);
    if (vb) {
      const parts = vb[1].trim().split(/\s+/).map(Number);
      console.log(f.padEnd(42), `w=${parts[2].toFixed(0)}, h=${parts[3].toFixed(0)}, ratio=${(parts[3]/parts[2]).toFixed(2)}`);
    }
  });
});
