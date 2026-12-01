const { basename, join } = require('node:path');
const { createReadStream } = require('node:fs');
const { createInterface } = require('node:readline');

async function readInputs(fn) {
    const fileStream = createReadStream(fn);

    const rl = createInterface({ input: fileStream, crlfDelay: Infinity });

    const out = [];
    for await (const line of rl) {
        out.push(line);
    }
    return out;
}

const day = basename(process.argv[1]).split('_')[0];
const inputSourceFlag = process.argv[2] || 'real';

const inputsFN = inputSourceFlag === 'real'
    ? `${day}_input.txt`
    : `${day}_input_test.txt`;

const inputsAPAFN = join(__dirname, 'inputs', inputsFN);

readInputs(inputsAPAFN).then((data) => main(data));

const main = (data) => {
    const containerIds = data.map((id) => parseInt(id, 10));
    const idCounts = {};

    containerIds.forEach((id) => {
        const c = idCounts[id] ?? 0;
        idCounts[id] = c + 1;
    });

    const topCounts = Object.entries(idCounts).sort(([_idA, countA], [_idB, countB]) => countB - countA);

    let commonIdProduct = 1;
    let uncommonIdProduct = 1;

    const len = topCounts.length - 1;
    for (let i = 0; i < 3; i++) {
        commonIdProduct *= topCounts[i][0];
        uncommonIdProduct *= topCounts[len - i][0];
    }

    console.log(`Top 3 common IDs product   = ${commonIdProduct}`);
    console.log(`Top 3 uncommon IDs product = ${uncommonIdProduct}`);
};
