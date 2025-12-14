<?php
declare(strict_types=1);
define('DEBUG', false);

function importJunctionBoxCoords(string $coordsRPAFN): array
{
    try {
        $coordLines = file($coordsRPAFN, FILE_IGNORE_NEW_LINES);

        $coordTriples = [];
        foreach ($coordLines as $idx => $line) {
            $coords = explode(',', $line);
            $x = filter_var($coords[0] ?? null, FILTER_VALIDATE_INT);
            $y = filter_var($coords[1] ?? null, FILTER_VALIDATE_INT);
            $z = filter_var($coords[2] ?? null, FILTER_VALIDATE_INT);

            $filteredCoordinates = [$x, $y, $z];

            if (in_array(false, $filteredCoordinates, true)) {
                throw new Exception("Failed to parse coordinates. Line {$idx}. Content '{$line}'");
            }

            $coordTriples[] = $filteredCoordinates;
        }
        return $coordTriples;

    } catch (Exception $e) {
        echo "Error while reading file '{$coordsRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

function sortedDistances(array &$coordTriples): array
{
    /* Associative array:
     *  - keys are floating point distances as strings.
     *  - values are arrays of coord list index pairs
     * Example: [ '5.0' => [[3, 4]] ]
     * The distance between points 3 and 4 is 5.0.
     */
    $distances = [];

    for ($idx = 0; $idx < count($coordTriples) - 1; $idx++) {
        for ($jdx = $idx + 1; $jdx < count($coordTriples); $jdx++) {
            [$x1, $y1, $z1] = $coordTriples[$idx];
            [$x2, $y2, $z2] = $coordTriples[$jdx];
            
            // $distKey = '' . sqrt(pow($x1 - $x2, 2) + pow($y1 - $y2, 2) + pow($z1 - $z2, 2));
            // only need relative distances for sorting, skip sqrt()
            $distKey = pow($x1 - $x2, 2) + pow($y1 - $y2, 2) + pow($z1 - $z2, 2);

            if (!isset($distKey, $distances)) {
                $distances[$distKey] = [];
            }

            $distances[$distKey][] = [$idx, $jdx];
        }
    }

    ksort($distances, SORT_NUMERIC);
    return $distances;
}

function makeNShortestJunctionBoxConnections(array &$sortedDistances, array &$coordTriples, int|null $maxConnections): array
{
    /* 2D array of junction box indices (into $coordTriples).
     * These sets are kept disjoint at each iteration.
     */
    $junctionBoxCircuits = [];

    $keepConnectingUntilOneCircuitContainsAllBoxes = ($maxConnections === null);

    $numJBoxes = count($coordTriples);

    $connCount = 0;
    $jBoxIdxA = null;
    $jBoxIdxB = null;

    // iterate over distances descending - shortest connections first
    foreach ($sortedDistances as $distance => $coordIndexPairs) {
        // iterate over pairs of junction box coordinates (which are the same distance apart)
        foreach ($coordIndexPairs as [$jBoxIdxA, $jBoxIdxB]) {

            $connCount += 1;
            // Keep track of which circuits were found to contain a box
            $existingCircuitIndices = [];

            foreach ($junctionBoxCircuits as $jdx => $circuit) {
                $circuitContainsBoxA = in_array($jBoxIdxA, $circuit, true);
                $circuitContainsBoxB = in_array($jBoxIdxB, $circuit, true);

                if ($circuitContainsBoxA || $circuitContainsBoxB) {
                    $existingCircuitIndices[] = $jdx;

                    if ($circuitContainsBoxA && $circuitContainsBoxB) {
                        // A single disjoint circuit contains both boxes. Done
                        break;
                    } else {
                        $junctionBoxCircuits[$jdx][] = ($circuitContainsBoxA) ? $jBoxIdxB : $jBoxIdxA;
                    }

                    // $jBoxIdxA, $jBoxIdxB appear in different disjoint circuits. Done
                    if (count($existingCircuitIndices) === 2) {
                        break;
                    }
                }
            }

            switch (count($existingCircuitIndices)) {
                case 0:
                    // The two connected boxes form a new circuit
                    $junctionBoxCircuits[] = [$jBoxIdxA, $jBoxIdxB];
                    break;
                case 1:
                    // One circuit already contained both newly connected boxes
                    break;
                case 2:
                    // Each box was already contained in a different circuit
                    // Combine intersecting arrays, keeping circuits disjoint
                    [$circuitXIdx, $circuitYIdx] = $existingCircuitIndices;
                    $mergedCircuit = array_merge($junctionBoxCircuits[$circuitXIdx], $junctionBoxCircuits[$circuitYIdx]);
                    $junctionBoxCircuits[$circuitXIdx] = array_unique($mergedCircuit);
                    // sparse array indices are no problem
                    unset($junctionBoxCircuits[$circuitYIdx]);
                    break;
                default:
                    //
            }

            if (   $connCount === $maxConnections // part One
                || $keepConnectingUntilOneCircuitContainsAllBoxes && count($junctionBoxCircuits[0]) === $numJBoxes // part Two
               )
            {
                break 2;
            }
        }
    }
    return [
        'circuits' => $junctionBoxCircuits,
        'finalConnectionPair' => [$coordTriples[$jBoxIdxA], $coordTriples[$jBoxIdxB]],
    ];
}

function multNLargestCircuitSizes(array &$circuitsSortedBySize, array &$coordTriples, int $n): int
{
    $circuitSizeMult = 1;
    for ($idx = 0; $idx < $n; $idx++) {
        $circuit = $circuitsSortedBySize[$idx];
        $circuitSizeMult *= count($circuit);

        if (DEBUG) {
            echo "Circuit {$idx}:\n------------------------------------\n";
            foreach ($circuit as $boxIdx) {
                echo '    ' .implode(',', $coordTriples[$boxIdx]) . PHP_EOL;
            }
        }
    }
    return $circuitSizeMult;
}

function main(string $inputRPAFN): void
{
    $coordTriples = importJunctionBoxCoords($inputRPAFN);
    $sortedDistances = sortedDistances($coordTriples);

    // Part One
    ['circuits' => $circuits] = makeNShortestJunctionBoxConnections($sortedDistances, $coordTriples, 1000);

    function compareArrayLengthDesc(array $a, array $b) {
        return count($b) <=> count($a);
    }
    usort($circuits, 'compareArrayLengthDesc');

    $topThreeCircuitSizesProduct = multNLargestCircuitSizes($circuits, $coordTriples, 3);
    echo "Part One: Three largest circuit sizes multiplied: {$topThreeCircuitSizesProduct}\n";

    // Part Two
    ['finalConnectionPair' => $finalConnectionPair] = makeNShortestJunctionBoxConnections($sortedDistances, $coordTriples, null);
    
    [$boxA, $boxB] = $finalConnectionPair;
    
    $xCoordProduct = $boxA[0] * $boxB[0];
    if (DEBUG) echo "Final connected box coords: " . implode(',', $boxA) . ' and ' . implode(',', $boxB) . PHP_EOL;
    echo "Part Two: Cable distance to wall: {$xCoordProduct}\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
