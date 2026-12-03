const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');
const docPath = path.join(baseDir, 'DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.doc');

let html = fs.readFileSync(htmlPath, 'utf8');

// Inject Word XML namespace and page setup
const wordDoc = `<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
<head>
<meta charset="utf-8">
<!--[if gte mso 9]>
<xml>
<w:WordDocument>
<w:View>Print</w:View>
<w:Zoom>100</w:Zoom>
<w:DoNotOptimizeForBrowser/>
</w:WordDocument>
</xml>
<![endif]-->
${html.slice(html.indexOf('<style>'), html.indexOf('</style>') + 8)}
</head>
${html.slice(html.indexOf('<body>'), html.indexOf('</html>') + 7)}
`;

fs.writeFileSync(docPath, wordDoc, 'utf8');
console.log('Word DOC generated successfully:', docPath, fs.statSync(docPath).size, 'bytes');
