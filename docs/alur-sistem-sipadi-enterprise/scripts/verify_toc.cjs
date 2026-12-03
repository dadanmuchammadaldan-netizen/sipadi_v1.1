const fs = require('fs');
const { execSync } = require('child_process');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const htmlPath = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/verify_toc_page.html';
const pngPath = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/verify_toc_page.png';

const fullHtml = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');
const start = fullHtml.indexOf('<div class="toc-page-container">');
const end = fullHtml.indexOf('<!-- PAGES 3+:');
const tocSnippet = fullHtml.slice(start, end);

const styleStart = fullHtml.indexOf('<style>');
const styleEnd = fullHtml.indexOf('</style>');
const styleContent = fullHtml.slice(styleStart + 7, styleEnd);

const tocOnlyHtml = `<!DOCTYPE html><html><head><meta charset="utf-8">
<style>
  body { font-family: 'Segoe UI', Arial, sans-serif; background: #fff; margin: 30px 45px; }
  ${styleContent}
</style>
</head><body>${tocSnippet}</body></html>`;

fs.writeFileSync(htmlPath, tocOnlyHtml);
execSync(`"${edgePath}" --headless --disable-gpu --user-data-dir="C:\\Users\\ITDEV01\\AppData\\Local\\Temp\\edge_toc_tmp" --screenshot="${pngPath}" --window-size=1000,1200 "file:///${htmlPath}"`);
console.log('TOC screenshot generated successfully!');
