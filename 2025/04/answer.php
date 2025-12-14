<?php
declare(strict_types=1);
define('DEBUG', false);

function importFloorPlan(string $floorPlanRPAFN): array
{
    try {
        $fileLines = file($floorPlanRPAFN);
        $floorPlan = array_fill(0, count($fileLines), []);

        /* Populate 2D array. Encode paper rolls as 1, spaces as 0. */
        foreach ($fileLines as $idx => $line) {
            foreach (str_split($line, 1) as $char) {
                switch ($char) {
                    case '@':
                        $floorPlan[$idx][] = 1;
                        break;
                    case '.':
                        $floorPlan[$idx][] = 0;
                        break;
                    default:
                        // Do nothing for trailing newline
                }
            }
        }

        return $floorPlan;
    } catch (Exception $e) {
        echo "Error while reading file '{$floorPlanRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

function floorPlanNeighbours(array $floorPlan): array
{
    $yDimension = count($floorPlan);
    $xDimension = count($floorPlan[1]);

    $neighbours = array_fill(
        0,
        $yDimension,
        array_fill(0, $xDimension, null),
    );

    for ($y = 0; $y < $yDimension; $y++) {
        for ($x = 0; $x < $xDimension; $x++) {
            // Coordinates contain a free space
            if ($floorPlan[$y][$x] === 0) {
                continue;
            }
            // Coordinates contain a paper roll
            $numNeighbours = 0;

            $isInitialYRow = $y === 0;
            $isFinalYRow = $y === ($yDimension - 1);
            $isInitialXCol = $x === 0;
            $isFinalXCol = $x === ($xDimension - 1);

            if (!$isInitialXCol) $numNeighbours += $floorPlan[$y][$x - 1];
            if (!$isFinalXCol) $numNeighbours += $floorPlan[$y][$x + 1];

            if (!$isInitialYRow) {
                $numNeighbours += $floorPlan[$y - 1][$x];
                if (!$isInitialXCol) $numNeighbours += $floorPlan[$y - 1][$x - 1];
                if (!$isFinalXCol) $numNeighbours += $floorPlan[$y - 1][$x + 1];
            }
            if (!$isFinalYRow) {
                $numNeighbours += $floorPlan[$y + 1][$x];
                if (!$isInitialXCol) $numNeighbours += $floorPlan[$y + 1][$x - 1];
                if (!$isFinalXCol) $numNeighbours += $floorPlan[$y + 1][$x + 1];
            }

            $neighbours[$y][$x] = $numNeighbours;
        }
    }

    return $neighbours;
}

function clearCellsWithLowNeighbourCount(array &$floorPlan, array &$neighbours, int $maxNeighbours): int
{
    $numClearedCells = 0;

    foreach ($neighbours as $y => $row) {
        foreach ($row as $x => $numNeighbours) {
            if (!is_null($numNeighbours) && $numNeighbours < $maxNeighbours) {
                $numClearedCells += 1;
                $floorPlan[$y][$x] = 0;
            }
        }
    }

    return $numClearedCells;
}

function emitFloorPlan(array $floorPlan)
{
    echo "\n--------------------------------\n";
    foreach ($floorPlan as $planRow) {
        $rowNullsToPeriod = array_map(function ($cellNeighbours) {
            return is_null($cellNeighbours) ? '.' : $cellNeighbours;
        }, $planRow);

        echo implode(' ', $rowNullsToPeriod) . PHP_EOL;
    }
    echo "--------------------------------\n";
}

function main(string $floorPlanRPAFN)
{
    $floorPlan = importFloorPlan($floorPlanRPAFN);
    $neighbours = floorPlanNeighbours($floorPlan);

    $numClearedCells = clearCellsWithLowNeighbourCount($floorPlan, $neighbours, 4);
    echo "Part One: cleared a total of {$numClearedCells} cells\n";

    $totalClearedCells = 0;

    do {
        if (DEBUG) echo "Cleared paper rolls from {$numClearedCells} cells\n";

        $totalClearedCells += $numClearedCells;
        // Recalculating the entire number-of-neighbours array is wasteful
        $neighbours = floorPlanNeighbours($floorPlan);
        $numClearedCells = clearCellsWithLowNeighbourCount($floorPlan, $neighbours, 4);

    } while ($numClearedCells > 0);
    
    echo "Part Two: cleared a total of {$totalClearedCells} cells\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
