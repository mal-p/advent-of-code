<?php
declare(strict_types=1);
define('DEBUG', false);

function importIngredients(string $ingredientsRPAFN): array
{
    try {
        $fileLines = file($ingredientsRPAFN, FILE_IGNORE_NEW_LINES);

        $freshRanges = [];
        $ingredientIds = [];

        foreach ($fileLines as $line) {
            $matches = [];
            if (preg_match('/^(\d+)-(\d+)\s*/', $line, $matches)) {
                // (inclusive) range X-Y
                $rangeStart = (int)$matches[1];
                $rangeEnd = (int)$matches[2];
                $freshRanges[] = [$rangeStart, $rangeEnd];
            } else if (trim($line) === '') {
                // separating line
            } else {
                // ingredient id
                $ingredientId = filter_var($line, FILTER_VALIDATE_INT);
                if ($ingredientId === false) {
                    throw new Exception("Failed to parse input line '{$line}'");
                }

                $ingredientIds[] = $ingredientId;
            }
        }
        return [$freshRanges, $ingredientIds];

    } catch (Exception $e) {
        echo "Error while reading file '{$ingredientsRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

function countFreshIngredients(array &$freshRanges, array &$ingredientIds): int
{
    $count = 0;
    foreach ($ingredientIds as $id) {
        foreach ($freshRanges as [$start, $end]) {
            if ($id >= $start && $id <= $end) {
                $count += 1;
                break;
            }
        }
    }
    return $count;
}

function sortRanges(array &$freshRanges): void
{
    function compareRanges(array $a, array $b): int
    {
        [$startA, $endA] = $a;
        [$startB, $endB] = $b;

        if ($startA === $startB) {
            return $endA <=> $endB;
        }

        return $startA <=> $startB;
    }

    usort($freshRanges, 'compareRanges');
}

function combineOverlappingRanges(array &$sortedRanges): array
{
    $numInputRanges = count($sortedRanges);
    if ($numInputRanges === 0) {
        return [];
    }

    $combinedRanges = [];
    $idx = 0;
    $jdx = 0;

    $combinedRanges[] = $sortedRanges[$idx];
    $idx += 1;

    while ($idx < $numInputRanges) {
        [$nextStart, $nextEnd] = $sortedRanges[$idx];
        [$comboStart, $comboEnd] = $combinedRanges[$jdx];

        // Ranges are disjoint
        if ($nextStart > ($comboEnd + 1)) {
            // (plus one allows combining disjoint ranges with empty set inbetween)
            $combinedRanges[] = $sortedRanges[$idx];
            $jdx += 1;
        } else {
            // Update current combo range upper bound
            $combinedRanges[$jdx][1] = max($comboEnd, $nextEnd);
        }

        $idx += 1;
    }

    if (DEBUG) {
        $numOutputRanges = count($combinedRanges);
        echo "{$numInputRanges} sorted input ranges reduced to {$numOutputRanges} combined ranges\n";
    }
    return $combinedRanges;
}

function countFreshIngredientIds(array &$disjointRanges): int
{
    $count = 0;
    foreach ($disjointRanges as [$start, $end]) {
        $count += ($end - $start + 1); // all intervals are closed
    }
    return $count;
}

function main(string $inputRPAFN): void
{
    [$freshRanges, $ingredientIds] = importIngredients($inputRPAFN);

    $numFreshIngredients = countFreshIngredients($freshRanges, $ingredientIds);
    echo "Part One: Fresh ingredient count: {$numFreshIngredients}\n";

    sortRanges($freshRanges);
    $combinedRanges = combineOverlappingRanges($freshRanges);
    $numValidFreshIngredientIds = countFreshIngredientIds($combinedRanges);
    echo "Part Two: Valid fresh ingredient id count: {$numValidFreshIngredientIds}\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
