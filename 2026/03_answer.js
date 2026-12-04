const { loadInput } = require('./lib/input');

const TREE = '#';

const parseInput = (data) => {
    const height = data.length;
    const width = data[0]?.length ?? 0;

    if (!width || !height) {
        throw new Error('Input tree map is invalid');
    }

    const grid = [];
    data.forEach((line) => {
        grid.push(line.split(''));
    });

    return { grid };
};

const printGrid = (grid) => {
    const width = grid[0].length;

    const xAxis = grid[0].map((_val, idx) => idx).join(' ');
    console.log(`   | ${xAxis}`);
    console.log('-'.repeat(2 * width + 4));

    grid.forEach((row, idx) => {
        const paddedIdx = idx.toString().padStart(2, '0');
        const output = row.join(' ');
        console.log(`${paddedIdx} | ${output}`);
    });
    console.log('-'.repeat(2 * width + 4));
};

const isTree = (grid, col, row) => {
    return grid[row]?.[col] === TREE;
};

const countGridAlignedSquares = (grid) => {
    let squareCount = 0;

    const greatestYIdx = grid.length - 1;

    // walk left-to-right, top-to-bottom
    grid.forEach((row, y) => {
        const treeXPos = row.flatMap((sym, idx) => sym === TREE ? [idx] : []);
    
        for (let i = 0; i < treeXPos.length - 1; i++) {
            for (let j = i + 1; j < treeXPos.length; j++) {
                const x1 = treeXPos[i];
                const x2 = treeXPos[j];
                const sqDim = x2 - x1;

                if ((y + sqDim) > greatestYIdx) break;

                const isSquare = isTree(grid, x1, y + sqDim) && isTree(grid, x2, y + sqDim);
                if (isSquare) {
                    squareCount += 1;
                }
            }
        }
    });

    console.log(`Right-angled square count: ${squareCount}`);
    return squareCount;
};

const countAllSquares = (grid) => {
    let squareCount = 0;

    // walk left-to-right, top-to-bottom
    let treeCoords = [];
    for (let y = 0; y < grid.length; y++) {
        const row = grid[y];
        for (let x = 0; x < row.length; x++) {
            isTree(grid, x, y) && treeCoords.push([x, y]);
        }
    }

    // P1 is always 'top-left' of the rotated square
    treeCoords.forEach(([x1, y1], idx) => {
        treeCoords.slice(idx + 1).forEach(([x2, y2]) => {
            const dx = x2 - x1;
            const dy = y2 - y1; // always non-negative

            if (dx <= 0) {
                // consider this potential square from another starting poing
            } else {
                // P2 is connected to P1 - continue clockwise around sq
                const x3 = x2 - dy, y3 = y2 + dx;
                const x4 = x3 - dx, y4 = y3 - dy;

                if (isTree(grid, x3, y3) && isTree(grid, x4, y4)) {
                    squareCount += 1;
                }
            }
        });
    });

    console.log(`All square count: ${squareCount}`);
    return squareCount;
};

const { grid } = parseInput(loadInput());

countGridAlignedSquares(grid);
countAllSquares(grid);
