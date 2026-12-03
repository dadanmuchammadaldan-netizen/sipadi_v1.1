const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const diagramsDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams';
const previewDir = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/scratch/diagram_previews';

if (!fs.existsSync(previewDir)) {
    fs.mkdirSync(previewDir, { recursive: true });
}

function expandSvgNodes(svgContent, extraH = 14, extraW = 8) {
    let result = svgContent;

    // Remove any previously injected custom style to avoid duplication
    result = result.replace(/<style id="custom-unclip">[\s\S]*?<\/style>/g, '');

    // Inject CSS for overflow visible and proper line-height
    const customStyle = `<style id="custom-unclip">
        foreignObject { overflow: visible !important; }
        .nodeLabel { line-height: 1.35 !important; display: inline-block; }
    </style>`;
    result = result.replace(/<style>/, customStyle + '\n<style>');

    // Regex to match node rect and foreignObject
    result = result.replace(/<rect class="basic label-container" style="([^"]*)" rx="([^"]*)" ry="([^"]*)" x="(-?\d+\.?\d*)" y="(-?\d+\.?\d*)" width="(\d+\.?\d*)" height="(\d+\.?\d*)"><\/rect>/g, 
    (match, style, rx, ry, x, y, w, h) => {
        const nx = parseFloat(x) - extraW / 2;
        const ny = parseFloat(y) - 2; // slight shift up
        const nw = parseFloat(w) + extraW;
        const nh = parseFloat(h) + extraH; // expand downwards
        return `<rect class="basic label-container" style="${style}" rx="${rx}" ry="${ry}" x="${nx}" y="${ny}" width="${nw}" height="${nh}"></rect>`;
    });

    // Also expand foreignObject height
    result = result.replace(/<foreignObject width="(\d+\.?\d*)" height="(\d+\.?\d*)">/g,
    (match, w, h) => {
        const nw = parseFloat(w) + extraW;
        const nh = parseFloat(h) + extraH + 4;
        return `<foreignObject width="${nw}" height="${nh}" style="overflow: visible;">`;
    });

    return result;
}

const files = fs.readdirSync(diagramsDir).filter(f => f.endsWith('.svg'));

console.log('Expanding and verifying all SVG diagrams...');

files.forEach(f => {
    const filePath = path.join(diagramsDir, f);
    const content = fs.readFileSync(filePath, 'utf8');
    const adjusted = expandSvgNodes(content, 14, 8);
    fs.writeFileSync(filePath, adjusted, 'utf8');

    // Generate HTML preview and screenshot
    const baseName = path.basename(f, '.svg');
    const htmlPath = path.join(previewDir, `${baseName}.html`);
    const pngPath = path.join(previewDir, `${baseName}.png`);

    fs.writeFileSync(htmlPath, `<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{background:#fff;margin:20px;font-family:'Segoe UI',sans-serif;} .wrap{max-width:850px;margin:auto;border:1px solid #e2e8f0;padding:20px;}</style></head><body><div class="wrap">${adjusted}</div></body></html>`, 'utf8');

    try {
        execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=950,1100 --screenshot="${pngPath}" file:///${htmlPath.replace(/\\/g, '/')}`, { stdio: 'ignore' });
        console.log(`[OK] ${f} expanded and preview saved.`);
    } catch(e) {
        console.error(`[ERR] Failed to preview ${f}:`, e.message);
    }
});

console.log('All diagrams successfully expanded and previewed!');
