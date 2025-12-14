<?php
declare(strict_types=1);
define('DEBUG', false);

function importFloorTileCoords(string $tileCoordsRPAFN): array
{
    try {
        $coordLines = file($tileCoordsRPAFN, FILE_IGNORE_NEW_LINES);

        $redTileCoords = [];
        foreach ($coordLines as $idx => $line) {
            $coords = explode(',', $line);
            $x = filter_var($coords[0] ?? null, FILTER_VALIDATE_INT);
            $y = filter_var($coords[1] ?? null, FILTER_VALIDATE_INT);

            $filteredCoordinates = [$x, $y];

            if (in_array(false, $filteredCoordinates, true)) {
                throw new Exception("Failed to parse coordinates. Line {$idx}. Content '{$line}'");
            }

            $redTileCoords[] = $filteredCoordinates;
        }
        return $redTileCoords;

    } catch (Exception $e) {
        echo "Error while reading file '{$tileCoordsRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

function squareContainsOnlyGreenTiles(array $point1, array $point2, array|null &$redGreemLimitsByRow): bool
{
    /**
     * @FIXME
     * The runtime for part two is > 100 seconds
     * Refactor to test point-in-polygon
     */
    [$x1, $y1] = $point1;
    [$x2, $y2] = $point2;

    $xMin = min($x1, $x2);
    $xMax = max($x1, $x2);
    $yMin = min($y1, $y2);
    $yMax = max($y1, $y2);

    for ($row = $yMin; $row <= $yMax; $row++) {
        if (!array_key_exists($row, $redGreemLimitsByRow)) {
            throw new Exception("Red green tile limits missing for row {$row}");
        }

        [$xMinForRow, $xMaxForRow] = $redGreemLimitsByRow[$row];
        if ($xMin < $xMinForRow || $xMax > $xMaxForRow) {
            return false;
        }
    }
    return true;
}

/**
 * @param array $redTileCoords  Mutated.
 */
function greatestRedCornerSquareArea(array &$redTileCoords, array|null &$redGreenTileLimitsByRow = null): int
{
    $testGreenTiles = (!is_null($redGreenTileLimitsByRow));
    /* We don't know the full dimensions of the floor but it doesn't matter.
     * For our purposes we can clamp at the most extreme red tile [x,y] coords.
     */
    $xMin = PHP_INT_MAX;
    $xMax = -1;
    $yMin = PHP_INT_MAX;
    $yMax = -1;

    foreach ($redTileCoords as [$x, $y]) {
        if ($x < $xMin) {
            $xMin = $x;
        } else if ($x > $xMax) {
            $xMax = $x;
        }
        if ($y < $yMin) {
            $yMin = $y;
        } else if ($y > $yMax) {
            $yMax = $y;
        }
    }

    $floorWidth = $xMax - $xMin + 1;

    /* Sort by y coordinate ascending
     * Part one runtime ~33ms vs 90ms without sorting
     */
    usort($redTileCoords, fn($a, $b) => $a[1] <=> $b[1]);

    if (DEBUG) echo "Floor width: {$floorWidth}\nyMax: {$yMax}\n";

    $maxArea = 0;
    $numTiles = count($redTileCoords);
    for ($idx = 0; $idx < $numTiles - 1; $idx++) {
        [$x1, $y1] = $redTileCoords[$idx];

        $maxPossibleAreaForY1 = ($yMax - $y1 + 1) * $floorWidth;
        if (DEBUG) echo "Compare point: [{$x1},{$y1}] ...\n";
        if (DEBUG) echo "\nMax area so far is {$maxArea}. Maximum possible area at this y1 row is {$maxPossibleAreaForY1}\n";
        if ($maxPossibleAreaForY1 <= $maxArea) {
            break;
        }

        for ($jdx = $numTiles - 1; $jdx > $idx; $jdx--) {
            [$x2, $y2] = $redTileCoords[$jdx];

            if (DEBUG) echo "    [{$x2},{$y2}]";

            // No need for abs() since y coords are sorted
            $maxPossibleAreaForY2 = ($y2 - $y1 + 1) * $floorWidth;
            if ($maxPossibleAreaForY2 <= $maxArea) {
                if (DEBUG) echo "        Max possible area {$maxPossibleAreaForY2} <= {$maxArea}\n";
                break;
            }

            $area = (abs($x2 - $x1) + 1) * ($y2 - $y1 + 1);

            if ($testGreenTiles) {
                if ($area > $maxArea && squareContainsOnlyGreenTiles([$x1, $y1], [$x2, $y2], $redGreenTileLimitsByRow)) {
                    $maxArea = $area;
                }
            } else {
                if (DEBUG) echo "        area {$area}\n";
                $maxArea = max($area, $maxArea);
            }
        }
    }
    return $maxArea;
}

/**
 * @param array $redTileCoords  Red tile coordinate order must match input file.
 */
function redGreenTileLimits(array &$redTileCoords): array
{
    function pushXCoordsForPolygonOutline(array &$point1, array &$point2, array &$redGreenTilesByRow)
    {
        [$x1, $y1] = $point1;
        [$x2, $y2] = $point2;

        if ($y1 === $y2) {
            if (!array_key_exists($y1, $redGreenTilesByRow)) {
                $redGreenTilesByRow[$y1] = [];
            }
            // skip values inbetween. We reduce this to simply x-min/x-max for each row below
            $redGreenTilesByRow[$y1][] = $x1;
            $redGreenTilesByRow[$y1][] = $x2;

        } else { // $x1 === $x2
            $yMin = min($y1, $y2);
            $yMax = max($y1, $y2);

            for ($y = $yMin; $y <= $yMax; $y++) {
                if (!array_key_exists($y, $redGreenTilesByRow)) {
                    $redGreenTilesByRow[$y] = [];
                }
                $redGreenTilesByRow[$y][] = $x1;
            }
        }
    }

    $redGreenTilesByRow = [];

    $tileCoordsLen = count($redTileCoords);
    for ($idx = 0; $idx < $tileCoordsLen; $idx++) {
        $point1 = $redTileCoords[$idx];
        $point2 = $redTileCoords[($idx + 1) % $tileCoordsLen];

        pushXCoordsForPolygonOutline($point1, $point2, $redGreenTilesByRow);
    }

    $redGreenTileLimitsByRow = [];
    foreach ($redGreenTilesByRow as $yCoord => $xCoords) {
        $redGreenTileLimitsByRow[$yCoord] = [min(...$xCoords), max(...$xCoords)];
    }

    return $redGreenTileLimitsByRow;
}

function main(string $inputRPAFN): void
{
    $redTileCoords = importFloorTileCoords($inputRPAFN);

    $redGreenTileLimitsByRow = redGreenTileLimits($redTileCoords);

    $maxArea = greatestRedCornerSquareArea($redTileCoords);
    echo "Part One: Max area for red tile cornered square: {$maxArea}\n";

    $maxArea = greatestRedCornerSquareArea($redTileCoords, $redGreenTileLimitsByRow);
    echo "Part Two: Max area for green tiles only: {$maxArea}\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n"; 
