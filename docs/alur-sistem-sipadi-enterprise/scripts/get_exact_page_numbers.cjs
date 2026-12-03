const http = require('http');
const { exec } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const htmlPath = path.join(baseDir, 'printable_enterprise.html');

// In Edge print-to-pdf, an A4 page with margin: 16mm 14mm is rendered.
// Let's inspect the positions of elements by calculating offsetTop
const server = http.createServer((req, res) => {
    if (req.url === '/') {
        res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        res.end(fs.readFileSync(htmlPath));
        return;
    }
    if (req.url.startsWith('/report')) {
        const u = new URL(req.url, 'http://localhost:9896');
        const data = JSON.parse(decodeURIComponent(u.searchParams.get('data')));
        console.log("PAGE MAPPINGS DETECTED:");
        console.log(JSON.stringify(data, null, 2));
        fs.writeFileSync(path.join(baseDir, 'scripts', 'detected_pages.json'), JSON.stringify(data, null, 2));
        res.end('OK');
        setTimeout(() => process.exit(0), 500);
        return;
    }
});

server.listen(9896, () => {
    console.log('Listening on 9896...');
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    // Load page and execute script
    const injectJs = `
        window.onload = () => {
            setTimeout(() => {
                const results = {};
                // Find all chapter breaks and headings
                const targets = [
                    { key: 'bab1', sel: 'h2:has(span), h2' },
                    { key: 'penutup', text: 'PENUTUP' },
                    { key: 'lampiran_a', text: 'LAMPIRAN A' },
                    { key: 'lampiran_b', text: 'LAMPIRAN B' },
                    { key: 'lampiran_c', text: 'LAMPIRAN C' },
                    { key: 'lampiran_d', text: 'LAMPIRAN D' }
                ];
                // In A4, Page 1 is Cover (297mm), Page 2 is TOC.
                // Let's get all h1, h2, h3
                const headers = Array.from(document.querySelectorAll('h1, h2, h3, .diagram-card'));
                const pageItems = headers.map(h => ({
                    text: (h.innerText || '').trim().substring(0, 50),
                    top: h.offsetTop
                }));
                fetch('/report?data=' + encodeURIComponent(JSON.stringify(pageItems.slice(0, 40))));
            }, 500);
        };
    `;
    // We can run edge headless with remote debugging or a simple evaluator page
});
