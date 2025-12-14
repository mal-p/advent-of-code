<?php
declare(strict_types=1);
define('DEBUG', false);

function importIdRanges(string $rangesRPAFN): array
{
    try {
        $fileContents = file_get_contents("./{$rangesRPAFN}", true);
        if (!$fileContents) {
            throw new Exception("Failed to load contents of file '{$rangesRPAFN}'");
        }

        $idRanges = array_map(function ($range) {
            return explode('-', $range);
        }, explode(',', $fileContents));

        return $idRanges;

    } catch (Exception $e) {
        echo "Error while reading file '{$rangesRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

function validateIdRange(string $start, string $end): array
{
    $startInt = filter_var($start, FILTER_VALIDATE_INT);
    $endInt = filter_var($end, FILTER_VALIDATE_INT);

    if ($startInt === false ) {
        throw new Exception("Invalid range start integer: {$start}");
    }
    if ($endInt === false ) {
        throw new Exception("Invalid range end integer: {$end}");
    }

    if ($start > $end) {
        if (DEBUG) echo 'End value is greater than start. Empty range.' . PHP_EOL;
        return [null, null];
    }

    return [$startInt, $endInt];
}

function findInvalidIdsPartOne(string $start, string $end, array &$invalidIds): void
{
    [$startInt, $endInt] = validateIdRange($start, $end);

    if (is_null($startInt)) return; // empty range

    $numStartDigits = strlen($start);
    $numEndDigits = strlen($end);

    if ($numStartDigits !== $numEndDigits) {
        if (DEBUG) echo "Range start and end digit counts differ. Handle sub-ranges:\n";
        
        $subRangeStart = $start;
        $numSubRangeDigits = strlen($subRangeStart);
        $rangeEnd = str_pad('',  $numSubRangeDigits, '9');

        do {
            findInvalidIdsPartOne($subRangeStart, $rangeEnd, $invalidIds);

            $numSubRangeDigits += 1;
            $subRangeStart = '1' . str_pad('',  $numSubRangeDigits - 1, '0');
            $rangeEnd = str_pad('',  $numSubRangeDigits, '9');

        } while ($numSubRangeDigits < $numEndDigits);

        findInvalidIdsPartOne($subRangeStart, $end, $invalidIds);
        return;
    }

    $numRangeDigits = $numStartDigits; // common to start and end

    // All invalid IDs must have an even number of digits
    if ($numRangeDigits % 2) {
        if (DEBUG) echo "Odd number of digits. No invalid IDs\n";
        return;
    }

    /* We want to test all possible invalid IDs of the form: XYZXYZ
     *   that is; test all permutations for repeated pattern XYZ
     * This is equivalent to all integers in the interval [XYZ, 999]
     *   assuming that the number of digits for our range doesn't roll over.
     */
    $idFirstHalfDigits = substr($start, 0, $numRangeDigits / 2);

    if (DEBUG) {
        echo "Common number of digits for range start/end: {$numRangeDigits}\n";
        echo "Initial first half digits: {$idFirstHalfDigits}\n";
    }

    $idCandidateStarts = (int)$idFirstHalfDigits;
    $idCandidate = (int)"{$idCandidateStarts}{$idCandidateStarts}";

    while (true) {
        if ($idCandidate > $endInt) {
            break;
        }

        if ($idCandidate >= $startInt) {
            if (DEBUG) echo "    Push invalid id: {$idCandidate}\n";
            $invalidIds[] = $idCandidate;
        }

        $idCandidateStarts += 1;
        $idCandidate = (int)"{$idCandidateStarts}{$idCandidateStarts}";
    }
    if (DEBUG) echo "Candidate invalid id {$idCandidate} outside range [{$start}, {$end}] - done\n";
}

function findInvalidIdsPartTwo(string $start, string $end, array &$invalidIds): void
{
    [$startInt, $endInt] = validateIdRange($start, $end);

    if (is_null($startInt)) return; // empty range

    $numStartDigits = strlen($start);
    $numEndDigits = strlen($end);

    if ($numStartDigits !== $numEndDigits) {
        if (DEBUG) echo "Range start and end digit counts differ. Handle sub-ranges:\n";
        
        $subRangeStart = $start;
        $numSubRangeDigits = strlen($subRangeStart);
        $rangeEnd = str_pad('',  $numSubRangeDigits, '9');

        do {
            findInvalidIdsPartTwo($subRangeStart, $rangeEnd, $invalidIds);

            $numSubRangeDigits += 1;
            $subRangeStart = '1' . str_pad('',  $numSubRangeDigits - 1, '0');
            $rangeEnd = str_pad('',  $numSubRangeDigits, '9');

        } while ($numSubRangeDigits < $numEndDigits);

        // Limit final sub-range end to starting $end value
        findInvalidIdsPartTwo($subRangeStart, $end, $invalidIds);
        return;
    }

    $numRangeDigits = $numStartDigits; // common to start and end

    if (DEBUG) echo "Common number of digits for range start/end: {$numRangeDigits}\n";

    /*
     * This logic will generate duplicate ID patterns e.g. '1' * 4 => '1111' === '11' * 2
     * We array_unique() below but would be better off using a Set.
     */
    /* Invalid ID patterns:
     *   1 - XXXXXX
     *   2 - XYXYXY
     *   3 - XZYXYZ
     */
    for ($numPatternDigits = 1; $numPatternDigits <= intdiv($numRangeDigits, 2); $numPatternDigits += 1) {
        if (DEBUG) echo "Consider patterns of length {$numPatternDigits}\n";
        $numPatternRepeats = intdiv($numRangeDigits, $numPatternDigits);

        if ($numRangeDigits !== $numPatternDigits * $numPatternRepeats) {
            if (DEBUG) echo "{$numPatternDigits} does not cleanly divide {$numRangeDigits} - continue\n";
            continue;
        }

        /* We want to test all possible invalid IDs of the form: XYZXYZ
         *   that is; test all permutations for repeated pattern XYZ
         * This is equivalent to all integers in the interval [XYZ, 999]
         *   assuming that the number of digits for our range doesn't roll over.
         */
        $patternDigits = substr($start, 0, $numPatternDigits);
        
        $idCandidateStarts = (int)$patternDigits;
        $idCandidate = (int)str_repeat("{$idCandidateStarts}", $numPatternRepeats);
        if (DEBUG) echo "    Initial pattern digits: '{$idCandidateStarts}', repeated {$numPatternRepeats} times => {$idCandidate}\n";

        while (true) {
            if ($idCandidate > $endInt) {
                break;
            }

            if ($idCandidate >= $startInt) {
                if (DEBUG) echo "        Push invalid id: {$idCandidate}\n";
                $invalidIds[] = $idCandidate;
            }

            $idCandidateStarts += 1;
            $idCandidate = (int)str_repeat("{$idCandidateStarts}", $numPatternRepeats);
        }
        if (DEBUG) echo "Candidate invalid id {$idCandidate} outside range [{$start}, {$end}] - done\n";
    }
}

function main(string $rangesRPAFN) {
    $idRanges = importIdRanges($rangesRPAFN);

    $invalidIdsPartOne = [];
    $invalidIdsPartTwo = [];

    foreach ($idRanges as $r) {
        [$start, $end] = $r;
        findInvalidIdsPartOne($start, $end, $invalidIdsPartOne);
        findInvalidIdsPartTwo($start, $end, $invalidIdsPartTwo);
    }

    $uniqueInvalidIdsOne = array_unique($invalidIdsPartOne);
    $invalidIdsSumOne = array_sum($uniqueInvalidIdsOne);
    echo "Part One: Invalid ID sum: {$invalidIdsSumOne}\n";

    $uniqueInvalidIdsTwo = array_unique($invalidIdsPartTwo);
    $invalidIdsSumTwo = array_sum($uniqueInvalidIdsTwo);
    echo "Part Two: Invalid ID sum: {$invalidIdsSumTwo}\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
