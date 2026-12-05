const { loadInput } = require('./lib/input');

const FREE_CHOICE = '?';

const codeMatch = (barcode, patternDigits) => {
    
    const numChunks = Math.ceil(barcode.length / patternDigits);
    const barcodeLettersByPatternIndex = Array.from({ length: patternDigits }, () => []);

    // compare all barcode values at positions modulo j
    for (let i = 0, offset = 0; i < numChunks; i++, offset += patternDigits) {
        for (let j = 0; j < patternDigits; j++) {
            const b = barcode[offset + j];
            if (b !== undefined) {
                barcodeLettersByPatternIndex[j].push(b);
            }
        }
    }

    for (let j = 0; j < patternDigits; j++) {
        const lettersAtPos = barcodeLettersByPatternIndex[j];
        let commonLetter = null;

        for (let k = 0; k < lettersAtPos.length; k++) {
            const letter = lettersAtPos[k];
            if (commonLetter === null || commonLetter === FREE_CHOICE) {
                commonLetter = letter;
            } else if (commonLetter !== letter && letter !== FREE_CHOICE) {
                return false;
            } else {
                // match
            }
        }
    }
    return true;
};

const barcodeInstructionLengthSum = (barcodes) => {
    let sum = 0;

    barcodes.forEach((barcode) => {
        for (let i = 1; i <= barcode.length; i++) {
            if (codeMatch(barcode, i)) {
                sum += i;
                break;
            }
        }
    });

    return sum;
};

const data = loadInput();
const sum1 = barcodeInstructionLengthSum(data);
const sum2 = barcodeInstructionLengthSum([data.join('')]);
console.log(`Sum part1: ${sum1}`);
console.log(`Sum part2: ${sum2}`);
