const http = require('http');
const { exec } = require('child_process');
const fs = require('fs');
const path = require('path');

const mermaidJsPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/mermaid.min.js';
const previewDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1';
const outSvg = path.join(previewDir, 'scratch', 'test_diag2_fixed.svg');
const outPng = path.join(previewDir, 'scratch', 'test_diag2_node_preview.png');

const ENTERPRISE_FLOW_THEME = `
    classDef headerNode fill:#0f172a,stroke:#1e293b,stroke-width:2px,color:#ffffff,font-weight:700
    classDef gateNode fill:#fef3c7,stroke:#d97706,stroke-width:2px,color:#78350f,font-weight:600
    classDef actionNode fill:#f0f9ff,stroke:#0284c7,stroke-width:1.5px,color:#0c4a6e,font-weight:600
    classDef successNode fill:#f0fdf4,stroke:#059669,stroke-width:1.5px,color:#065f46,font-weight:600
    classDef warningNode fill:#fffbeb,stroke:#b45309,stroke-width:1.5px,color:#92400e,font-weight:600
    classDef dangerNode fill:#fef2f2,stroke:#dc2626,stroke-width:1.5px,color:#991b1b,font-weight:600
    classDef finishNode fill:#1e3a8a,stroke:#1e40af,stroke-width:2px,color:#ffffff,font-weight:700
`;

// Test code with extra vertical breathing space (<br/>)
const testCode = `flowchart TD
${ENTERPRISE_FLOW_THEME}
    subgraph Step1 ["📥 1. PERMINTAAN BUKA DOKUMEN"]
        direction TB
        Req(["Buka Dokumen<br/>(Detail Web / Cetak PDF / Arsip)<br/>&nbsp;"]):::headerNode --> CheckEngine{"Memiliki Data di<br/>tb_document_recipients?<br/>&nbsp;"}:::gateNode
    end

    subgraph Step2 ["⚖️ 2. DUAL-ENGINE ADAPTER RESOLUTION"]
        direction TB
        subgraph EngineModern ["🟢 JALUR MODERN (SSOT 100% ASSIGNMENT)"]
            direction TB
            Mod1["Baca tb_document_recipients:<br/>• Kepada: type = TO (Urutan sequence)<br/>• Tembusan: type = CC (Jabatan Saja, Tanpa Nama)<br/>&nbsp;"]:::successNode
            Mod2["Baca tb_document_actors:<br/>• Konseptor, Pemeriksa & Penandatangan<br/>&nbsp;"]:::successNode
            Mod1 --> Mod2
        end

        subgraph EngineLegacy ["🟡 JALUR DATA LAMA (FALLBACK ADAPTER)"]
            direction TB
            Leg1{"Cek Relasi Dokumen Lama<br/>&nbsp;"}:::gateNode
            Leg2["Fallback Relasional:<br/>Baca tb_penerima_surat_keluar / tembusan<br/>&nbsp;"]:::warningNode
            Leg3["Fallback Teks Bebas:<br/>Baca multiline tujuan_surat<br/>&nbsp;"]:::warningNode
            Leg1 -- "Ada Relasi" --> Leg2
            Leg1 -- "Teks Saja" --> Leg3
        end

        CheckEngine -- "Ya (Dokumen Baru)" --> EngineModern
        CheckEngine -- "Tidak (Dokumen Lama)" --> EngineLegacy
    end

    subgraph Step3 ["📄 3. OUTPUT RESMI TANPA ERROR"]
        direction TB
        UnifiedPayload["Standarisasi Payload Sesuai Format Era<br/>&nbsp;"]:::actionNode
        OutputFinal(["Tampilan Web Presisi / Cetak PDF Sah<br/>&nbsp;"]):::finishNode
        EngineModern --> UnifiedPayload
        EngineLegacy --> UnifiedPayload
        UnifiedPayload --> OutputFinal
    end
`;

const server = http.createServer((req, res) => {
    if (req.url === '/mermaid.min.js') {
        res.writeHead(200, { 'Content-Type': 'application/javascript' });
        res.end(fs.readFileSync(mermaidJsPath));
        return;
    }
    if (req.method === 'POST' && req.url === '/save') {
        let body = '';
        req.on('data', c => body += c);
        req.on('end', () => {
            fs.writeFileSync(outSvg, body, 'utf8');
            console.log('Saved test SVG:', outSvg, 'size:', body.length);
            res.writeHead(200);
            res.end('OK');
            
            // Now render this SVG to an HTML and take screenshot with Edge
            const testHtml = path.join(previewDir, 'scratch', 'test_diag2.html');
            fs.writeFileSync(testHtml, `<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{background:#fff;margin:20px;font-family:'Segoe UI',sans-serif;}</style></head><body><div style="max-width:800px;margin:auto;">${body}</div></body></html>`, 'utf8');
            const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
            exec(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=950,1100 --screenshot="${outPng}" file:///${testHtml.replace(/\\/g, '/')}`, () => {
                console.log('Saved test screenshot:', outPng);
                process.exit(0);
            });
        });
        return;
    }

    res.writeHead(200, { 'Content-Type': 'text/html' });
    res.end(`
        <!DOCTYPE html>
        <html>
        <head>
            <script src="/mermaid.min.js"></script>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; }
                .node foreignObject { overflow: visible !important; }
                .node .label { line-height: 1.35 !important; }
            </style>
        </head>
        <body>
            <div id="graph"></div>
            <script>
                mermaid.initialize({
                    startOnLoad: false,
                    theme: 'base',
                    themeVariables: {
                        fontFamily: "'Segoe UI', Arial, sans-serif",
                        fontSize: '12.5px',
                        lineColor: '#334155',
                        primaryColor: '#f8fafc',
                        primaryBorderColor: '#64748b'
                    },
                    flowchart: {
                        htmlLabels: true,
                        curve: 'basis',
                        nodeSpacing: 35,
                        rankSpacing: 35,
                        padding: 15
                    }
                });
                async function run() {
                    const { svg } = await mermaid.render('testSvg', ${JSON.stringify(testCode)});
                    await fetch('/save', { method: 'POST', body: svg });
                }
                run();
            </script>
        </body>
        </html>
    `);
});

server.listen(9879, () => {
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    exec(`"${edgePath}" --headless --no-sandbox http://localhost:9879/`);
});
