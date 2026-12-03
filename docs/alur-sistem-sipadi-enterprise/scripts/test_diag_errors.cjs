const http = require('http');
const { exec } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const scriptsDir = path.join(baseDir, 'scripts');
const mermaidJsPath = path.join(scriptsDir, 'mermaid.min.js');
const { lampiranDiagramsData } = require('./diagrams_data_lampiran.cjs');

const d13 = lampiranDiagramsData.find(d => d.name === '13_dfd_level_0_konteks');
const d19 = lampiranDiagramsData.find(d => d.name === '19_drd_physical_erd_database');

const server = http.createServer((req, res) => {
    if (req.url === '/mermaid.min.js') {
        res.writeHead(200, { 'Content-Type': 'application/javascript' });
        res.end(fs.readFileSync(mermaidJsPath));
        return;
    }
    if (req.url === '/') {
        res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        res.end(`
            <!DOCTYPE html>
            <html>
            <head><script src="/mermaid.min.js"></script></head>
            <body>
            <div id="d13"></div>
            <div id="d19"></div>
            <script>
                mermaid.initialize({ startOnLoad: false });
                async function log(msg) {
                    await fetch('/log?msg=' + encodeURIComponent(msg));
                }
                async function test() {
                    try {
                        await log("Testing D13...");
                        await mermaid.render('d13_svg', ${JSON.stringify(d13.code)});
                        await log("D13 SUCCESS!");
                    } catch (e) {
                        await log("D13 ERROR: " + e.message);
                    }

                    try {
                        await log("Testing D19...");
                        await mermaid.render('d19_svg', ${JSON.stringify(d19.code)});
                        await log("D19 SUCCESS!");
                    } catch (e) {
                        await log("D19 ERROR: " + e.message);
                    }
                    await log("ALL DONE");
                    fetch('/done');
                }
                window.onload = test;
            </script>
            </body>
            </html>
        `);
        return;
    }
    if (req.url.startsWith('/log')) {
        const u = new URL(req.url, 'http://localhost:9891');
        console.log("BROWSER LOG:", u.searchParams.get('msg'));
        res.end('OK');
        return;
    }
    if (req.url === '/done') {
        res.end('OK');
        setTimeout(() => process.exit(0), 500);
        return;
    }
});

server.listen(9891, () => {
    console.log('Listening on 9891...');
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const edgeCmd = `"${edgePath}" --headless=new --no-sandbox --disable-gpu http://localhost:9891/`;
    exec(edgeCmd);
});
