const { loadInput } = require('./lib/input');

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

main(loadInput());
