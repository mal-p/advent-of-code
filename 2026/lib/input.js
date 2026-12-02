const { readFileSync } = require('node:fs');
const { basename, dirname, join } = require('node:path');

const loadInput = () => {
    const scriptPath = process.argv[1];
    const day = basename(scriptPath).split('_')[0];
    const variant = process.argv[2]; // e.g. "test" or undefined

    const fileName = variant ? `${day}_input_${variant}.txt` : `${day}_input.txt`;
    const filePath = join(dirname(scriptPath), 'inputs', fileName);

    try {
        return readFileSync(filePath, 'utf8').trimEnd().split(/\r?\n/);
    } catch (err) {
        if (err.code === 'ENOENT') {
            console.error(`Input file not found: ${filePath}`);
            process.exit(1);
        }
        throw err;
    }
}

module.exports = { loadInput };
