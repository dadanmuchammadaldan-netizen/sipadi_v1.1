const fs = require('fs');
const readline = require('readline');

const rl = readline.createInterface({
    input: fs.createReadStream('C:/Users/ITDEV01/.gemini/antigravity/brain/0013cd8f-7780-4895-9071-2ec233a990a1/.system_generated/logs/transcript_full.jsonl'),
    crlfDelay: Infinity
});

rl.on('line', (line) => {
    if (line.includes('"step_index":1074')) {
        const obj = JSON.parse(line);
        if (obj.tool_calls && obj.tool_calls[0] && obj.tool_calls[0].args) {
            const code = obj.tool_calls[0].args.Content;
            fs.writeFileSync('E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/previous_compile_book.cjs', code, 'utf8');
            console.log('Successfully saved to previous_compile_book.cjs');
        }
    }
});
