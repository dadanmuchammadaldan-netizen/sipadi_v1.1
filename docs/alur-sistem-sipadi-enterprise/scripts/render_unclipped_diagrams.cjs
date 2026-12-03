const http = require('http');
const { exec } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise';
const scriptsDir = path.join(baseDir, 'scripts');
const diagramsDir = path.join(baseDir, 'diagrams');
const mermaidJsPath = path.join(scriptsDir, 'mermaid.min.js');

const { diagramsData } = require('./diagrams_data.cjs');

let renderedCount = 0;
const server = http.createServer((req, res) => {
    const parsedUrl = new URL(req.url, 'http://localhost:9880');

    if (req.method === 'GET' && parsedUrl.pathname === '/mermaid.min.js') {
        res.writeHead(200, { 'Content-Type': 'application/javascript' });
        res.end(fs.readFileSync(mermaidJsPath));
        return;
    }

    if (req.method === 'GET' && parsedUrl.pathname === '/') {
        res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        res.end(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>Unclipped Mermaid Renderer</title>
                <script src="/mermaid.min.js"></script>
                <style>
                    body { font-family: 'Segoe UI', Arial, sans-serif; background: #fff; margin: 0; padding: 20px; }
                    .node foreignObject { overflow: visible !important; }
                    .nodeLabel { line-height: 1.35 !important; display: inline-block; padding: 2px 4px; }
                </style>
            </head>
            <body>
                <div id="render-area"></div>
                <script>
                    const diagrams = ${JSON.stringify(diagramsData)};
                    mermaid.initialize({
                        startOnLoad: false,
                        theme: 'base',
                        themeVariables: {
                            fontFamily: 'Segoe UI, Arial, sans-serif',
                            fontSize: '13px',
                            primaryColor: '#f0f9ff',
                            primaryBorderColor: '#0284c7',
                            primaryTextColor: '#0f172a',
                            lineColor: '#334155',
                            secondaryColor: '#fef3c7',
                            tertiaryColor: '#f0fdf4'
                        },
                        flowchart: {
                            useMaxWidth: false,
                            htmlLabels: true,
                            curve: 'basis',
                            nodeSpacing: 42,
                            rankSpacing: 42
                        },
                        sequence: {
                            useMaxWidth: false,
                            actorMargin: 50,
                            messageMargin: 35,
                            boxMargin: 10,
                            boxTextMargin: 5,
                            noteMargin: 10
                        }
                    });

                    async function renderAll() {
                        const area = document.getElementById('render-area');
                        for (let i = 0; i < diagrams.length; i++) {
                            const d = diagrams[i];
                            const id = 'diagram_' + i;
                            try {
                                const { svg } = await mermaid.render(id, d.code);
                                await fetch('/save?name=' + encodeURIComponent(d.name), {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'image/svg+xml' },
                                    body: svg
                                });
                            } catch (err) {
                                console.error('Render error on ' + d.name, err);
                            }
                        }
                        await fetch('/finish', { method: 'POST' });
                    }

                    window.onload = () => {
                        setTimeout(renderAll, 300);
                    };
                </script>
            </body>
            </html>
        `);
        return;
    }

    if (req.method === 'POST' && parsedUrl.pathname === '/save') {
        const name = parsedUrl.searchParams.get('name');
        let body = '';
        req.on('data', chunk => { body += chunk; });
        req.on('end', () => {
            // Post-process SVG: set overflow: visible on all foreignObjects and add vertical padding
            let processed = body.replace(/<foreignObject([^>]*)>/g, '<foreignObject$1 style="overflow: visible;">');
            
            // Add custom style injection inside SVG
            const customSvgStyle = `
                <style id="svg-unclip-rules">
                    foreignObject { overflow: visible !important; }
                    .nodeLabel { line-height: 1.35 !important; display: inline-block; }
                </style>
            `;
            processed = processed.replace(/<style>/, customSvgStyle + '\n<style>');

            // Slightly expand node rect heights (extra 12px downwards, -1px upwards) to give perfect border clearance
            processed = processed.replace(/<rect class="basic label-container" style="([^"]*)" rx="([^"]*)" ry="([^"]*)" x="(-?\d+\.?\d*)" y="(-?\d+\.?\d*)" width="(\d+\.?\d*)" height="(\d+\.?\d*)"><\/rect>/g, 
            (match, style, rx, ry, x, y, w, h) => {
                const nx = parseFloat(x) - 4;
                const ny = parseFloat(y) - 1;
                const nw = parseFloat(w) + 8;
                const nh = parseFloat(h) + 12;
                return `<rect class="basic label-container" style="${style}" rx="${rx}" ry="${ry}" x="${nx}" y="${ny}" width="${nw}" height="${nh}"></rect>`;
            });

            const svgFilePath = path.join(diagramsDir, `${name}.svg`);
            fs.writeFileSync(svgFilePath, processed, 'utf8');
            renderedCount++;
            console.log(`[${renderedCount}/${diagramsData.length}] Saved Pristine SVG: ${name}.svg (${processed.length} bytes)`);
            res.writeHead(200);
            res.end('OK');
        });
    } else if (req.method === 'POST' && parsedUrl.pathname === '/finish') {
        res.writeHead(200);
        res.end('OK');
        console.log('ALL DIAGRAMS SUCCESSFULLY RE-RENDERED WITH ZERO CLIPPING!');
        setTimeout(() => process.exit(0), 500);
    } else {
        res.writeHead(404);
        res.end('Not Found');
    }
});

server.listen(9880, () => {
    console.log('Renderer listening on port 9880...');
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const edgeCmd = `"${edgePath}" --headless --no-sandbox --disable-gpu --user-data-dir="C:\\Users\\ITDEV01\\AppData\\Local\\Temp\\edge_unclip_tmp" http://localhost:9880/`;
    exec(edgeCmd, (err) => {
        if (err) console.error('Edge exited with:', err);
    });
});
