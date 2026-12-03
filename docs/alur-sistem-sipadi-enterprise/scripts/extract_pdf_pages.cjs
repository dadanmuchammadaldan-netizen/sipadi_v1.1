const fs = require('fs');

const pdfPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf';
const buf = fs.readFileSync(pdfPath);
const str = buf.toString('latin1');

// Find all /Type /Page objects
const pageRegex = /\/Type\s*\/Page\b/g;
let match;
const pageIndices = [];
while ((match = pageRegex.exec(str)) !== null) {
    pageIndices.push(match.index);
}

console.log('Total /Type /Page found:', pageIndices.length);

// In PDF, each page object has a /Contents reference, or inline contents
// Let's use a simple regex to extract text within BT ... ET blocks
const zlib = require('zlib');

// Better yet: find all streams between << /Filter /FlateDecode ... >> stream ... endstream
const streamRegex = /<<[^>]*\/Filter\s*\/FlateDecode[^>]*>>\s*stream\r?\n([\s\S]*?)\r?\nendstream/g;
let streamMatch;
const textSnippets = [];

while ((streamMatch = streamRegex.exec(str)) !== null) {
    const rawStream = Buffer.from(streamMatch[1], 'latin1');
    try {
        const decompressed = zlib.inflateSync(rawStream).toString('utf8');
        // Extract text from (text) Tj or [(t)(e)(x)(t)] TJ
        const tjMatches = decompressed.match(/\((.*?)\)\s*Tj/g) || [];
        const tjText = tjMatches.map(m => m.replace(/^\(/, '').replace(/\)\s*Tj$/, '')).join(' ');
        if (tjText.trim().length > 0) {
            textSnippets.push(tjText.substring(0, 150));
        }
    } catch (e) {
        // Not all streams are text (some are images)
    }
}

console.log('Decompressed text streams found:', textSnippets.length);
textSnippets.forEach((snippet, i) => {
    console.log(`Stream ${i + 1}: ${snippet}`);
});
