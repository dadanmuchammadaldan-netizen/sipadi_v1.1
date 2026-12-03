const fs = require('fs');
const path = require('path');

const targetDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/assets';
if (!fs.existsSync(targetDir)) {
    fs.mkdirSync(targetDir, { recursive: true });
}

fs.copyFileSync('E:/Local/SIPADI/public/images/VERIFIKASI DOKUMEN/danantara.png', path.join(targetDir, 'logo_danantara_indonesia.png'));
fs.copyFileSync('E:/Local/SIPADI/public/danantara-indonesia-logo-png_seeklogo-643229-removebg-preview.png', path.join(targetDir, 'logo_danantara_square.png'));
fs.copyFileSync('E:/Local/SIPADI/public/images/Logo SHS Persero.png', path.join(targetDir, 'logo_sang_hyang_seri_persero.png'));
fs.copyFileSync('E:/Local/SIPADI/public/images/logo_shs_transparent.png', path.join(targetDir, 'logo_sang_hyang_seri_transparent.png'));

console.log('Logos successfully exported to docs/alur-sistem-sipadi-enterprise/assets/');
