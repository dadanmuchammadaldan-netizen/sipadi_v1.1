const fs = require('fs');
const path = require('path');
const dir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams';

fs.readdirSync(dir).filter(f => f.endsWith('.svg')).forEach(f => {
  const content = fs.readFileSync(path.join(dir, f), 'utf8');
  const vb = content.match(/viewBox="([^"]*)"/);
  const style = content.match(/max-width:\s*([^;"]*)/);
  let dims = '';
  if (vb) {
    const parts = vb[1].trim().split(/\s+/).map(Number);
    dims = `w=${parts[2]}, h=${parts[3]}, ratio=${(parts[3]/parts[2]).toFixed(2)}`;
  }
  console.log(f.padEnd(42), dims, '| style:', style ? style[1] : 'none');
});
