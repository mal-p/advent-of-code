const { loadInput } = require('./lib/input');

const opAppend = (data, val) => {
    if (data === 0) {
        return val;
    }
    return parseInt(`${data}${val}`, 10);
};

const opMult = (data, val) => {
    return data * val;
};

const opDiv = (data, val) => {
    if (val === 0) {
        throw new Error('division by zero');
    }
    return Math.floor(data / val);
};

const opReplaceAll = (data, search, replace) => {
    const replaced = `${data}`.replaceAll(`${search}`, `${replace}`);
    return parseInt(replaced, 10);
};

const opOctal = (data) => {
    return parseInt(data.toString(8), 10);
};

const opBksp = (data) => {
    const s = data.toString();
    return s.length === 1 ? 0 : parseInt(s.substr(0, s.length - 1) , 10);
};

const opBuilder = (input) => {
    const stripped = input.substr(1, input.length - 1);

    switch (stripped[0]) {
        case ('b'):
            return { sym: input, fn: (data) => opBksp(data) };
        case ('o'):
            return { sym: input, fn: (data) => opOctal(data) };
        case ('*'):
            return { sym: input, fn: (data) => opMult(data, parseInt(stripped.substr(1), 10))};
        case ('/'):
            return { sym: input, fn: (data) => opDiv(data, parseInt(stripped.substr(1), 10))};
        default: {
            const idx = stripped.indexOf('->');
            if (idx === -1) {
                return { sym: input, fn: (data) => opAppend(data, parseInt(stripped, 10)) };
            }

            const search = parseInt(stripped.substr(0, idx), 10);
            const replace = parseInt(stripped.substr(idx + 2), 10);
            return { sym: input, fn: (data) => opReplaceAll(data, search, replace) };
        }
    }
};

const maxNInputsHelper = (state, operations, numInputsRemaining, outputs) => {
    if (numInputsRemaining === 0) {
        return;
    }

    operations.forEach(({ fn }) => {
        const nextState = fn(state);
        outputs.add(nextState);

        return maxNInputsHelper(nextState, operations, numInputsRemaining - 1, outputs);
    });
};

const maxNInputs = (ops, maxInputs) => {
    const outputs = new Set();

    maxNInputsHelper(0, ops, maxInputs, outputs);

    return Array.from(outputs).reduce((prev, current) => prev + current, 0);
};

const keepInputtingUntilWePuke = (ops) => {
    const outputs = new Set([0]);
    let s = -1;

    while (outputs.size !== s) {
        s = outputs.size;

        const newOutputs = new Set();

        outputs.forEach((val) => {
            ops.forEach(({ fn }) => {
                const fOfVal = fn(val);
                if (`${fOfVal}`.length <= 4) {
                    newOutputs.add(fOfVal);
                }
            });
        });

        newOutputs.forEach((val) => {
            outputs.add(val);
        });
    }

    return Array.from(outputs).reduce((prev, current) => prev + current, 0);
};

const microwaveInputs = loadInput()[0].split(' ');
const ops = microwaveInputs.map((input) => opBuilder(input));

const p1Sum = maxNInputs(ops, 3);
console.log(`Part 1 sum = ${p1Sum}`);

const p2Sum = keepInputtingUntilWePuke(ops);
console.log(`Part 2 sum = ${p2Sum}`);
