const { execSync } = require('child_process');
const path = require('path');
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const outputPath = 'C:\\Users\\ITDEV01\\.gemini\\antigravity\\brain\\0013cd8f-7780-4895-9071-2ec233a990a1\\verify_siklus_2_cover.png';
const htmlUrl = 'file:///E:/Local/SIPADI/docs/laporan-audit-bug-sipadi-siklus-2/printable_audit_report_siklus_2.html';

const cmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1080,1520 --screenshot="${outputPath}" "${htmlUrl}"`;
console.log('Running:', cmd);
execSync(cmd, { stdio: 'inherit' });
console.log('Screenshot done!');
