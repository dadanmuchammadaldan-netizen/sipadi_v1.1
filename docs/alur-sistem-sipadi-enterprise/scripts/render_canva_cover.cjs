const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const pdfPath = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/.user_uploaded/media_1794999617660_fcf780a5.pdf';
const outPng = 'C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/canva_cover_rendered.png';

execSync(`"${edgePath}" --headless=new --no-sandbox --disable-gpu --window-size=1240,1754 --screenshot="${outPng}" file:///${pdfPath.replace(/\\/g, '/')}`, { stdio: 'inherit' });
console.log('Canva cover rendered to PNG:', outPng);
