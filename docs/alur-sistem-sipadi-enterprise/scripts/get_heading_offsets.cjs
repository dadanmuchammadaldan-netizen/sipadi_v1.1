const fs = require('fs');
const http = require('http');
const { exec } = require('child_process');

const html = fs.readFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/printable_enterprise.html', 'utf8');

const probeHtml = html.replace('</body>', `
<script>
window.addEventListener('load', () => {
    const items = [];
    document.querySelectorAll('h1, h2, h3').forEach(el => {
        const rect = el.getBoundingClientRect();
        items.push({
            tag: el.tagName,
            text: el.innerText.trim(),
            offsetTop: el.offsetTop,
            top: rect.top + window.scrollY
        });
    });
    fetch('/report', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(items)
    });
});
</script>
</body>`);

const server = http.createServer((req, res) => {
    if (req.method === 'POST' && req.url === '/report') {
        let body = '';
        req.on('data', c => body += c);
        req.on('end', () => {
            const data = JSON.parse(body);
            fs.writeFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/heading_offsets.json', JSON.stringify(data, null, 2));
            console.log('Offsets captured for', data.length, 'headings');
            res.writeHead(200);
            res.end('OK');
            setTimeout(() => process.exit(0), 500);
        });
    } else {
        res.writeHead(200, {'Content-Type': 'text/html'});
        res.end(probeHtml);
    }
});

server.listen(9877, () => {
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    exec(`"${edgePath}" --headless --no-sandbox http://localhost:9877/`);
});
