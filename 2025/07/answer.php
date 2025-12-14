<?php
declare(strict_types=1);

enum TachyonDiagSymbol: string {
    case entry = 'S';
    case space = '.';
    case splitter = '^';
    case beam = '|';
}

function importTachyonManifoldDiagram(string $diagramRPAFN): array
{
    try {
        $diagramLines = file($diagramRPAFN, FILE_IGNORE_NEW_LINES);

        $manifoldDiagram = [];
        foreach ($diagramLines as $line) {
            $manifoldDiagram[] = str_split($line);
        }

        return $manifoldDiagram;

    } catch (Exception $e) {
        echo "Error while reading file '{$diagramRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

function parseTachyonManifoldDiagram(array &$diagram): int
{
    if (count($diagram) === 0 || count($diagram[0]) === 0) {
        return 0;
    }

    $diagramWidth = count($diagram[0]);

    $beamSplitCount = 0;

    $simulationState = array_map(fn($sym) => TachyonDiagSymbol::tryFrom($sym), $diagram[0]);
    $nextSimulationState = array_fill(0, $diagramWidth, TachyonDiagSymbol::space);

    for ($idx = 1; $idx < count($diagram); $idx++) {
        $nextDiagRow = $diagram[$idx];

        for ($jdx = 0; $jdx < $diagramWidth; $jdx++) {
            $s = $simulationState[$jdx];
            $t = TachyonDiagSymbol::tryFrom($nextDiagRow[$jdx]);

            switch ($s) {
                case TachyonDiagSymbol::entry:
                    // beam entry can be handled as beam propagation - dropthrough
                case TachyonDiagSymbol::beam:
                    // Only 2 valid symbols for unprocessed diagram lines: ['.', '^']
                    if ($t === TachyonDiagSymbol::space) {
                        $nextSimulationState[$jdx] = TachyonDiagSymbol::beam;
                    } else if ($t === TachyonDiagSymbol::splitter) {
                        $beamSplitCount += 1;
                        /*
                         * Here we assume it is NOT valid to have another splitter directly
                         *   to the left/right on the next line.
                         */
                        if ($jdx > 0) {
                            $nextSimulationState[$jdx - 1] = TachyonDiagSymbol::beam;
                        }

                        $nextSimulationState[$jdx] = $t; // splitter

                        if ($jdx < $diagramWidth - 1) {
                            $nextSimulationState[$jdx + 1] = TachyonDiagSymbol::beam;
                        }

                        $jdx++;
                    }
                    break;
                case TachyonDiagSymbol::splitter:
                    $nextSimulationState[$jdx] = $t;
                    break;
                case TachyonDiagSymbol::space:
                    // any beam splitting for this index handle above
                    $nextSimulationState[$jdx] = $t;
                    break;
                default:
                    throw new Exception("Invalid symbol '{$s}' at row {$idx} col {$jdx}");
            }
        }

        $simulationState = $nextSimulationState;
    }

    return $beamSplitCount;
}

function parseQuantumTachyonManifoldDiagram(array &$diagram): int
{
    if (count($diagram) === 0 || count($diagram[0]) === 0) {
        echo "Empty manifold diagram\n";
        return 0;
    }

    $memo = []; // 'ROW#COL' => pathCount
    $beamIndex = null;

    foreach ($diagram[0] as $i => $char) {
        if ($char === TachyonDiagSymbol::entry->value) {
            $beamIndex = $i;
            break;
        }
    }

    if (is_null($beamIndex)) {
        echo "Missing beam entry symbol\n";
        return 0;
    }

    return quantumTachyonManifoldHelper($memo, $diagram, 0, $beamIndex);
}

function quantumTachyonManifoldHelper(
    array &$memo,
    array &$diagram,
    int $rowIdx,
    int $beamColIdx
): int
{
    if ($rowIdx < 0 || $rowIdx >= count($diagram)) {
        throw new Exception("Out-of-bounds diagram row index {$rowIdx}");
    }
    if ($rowIdx === count($diagram) - 1) {
        return 1;
    }

    $memoKey = "{$rowIdx}#{$beamColIdx}";
    if (array_key_exists($memoKey, $memo)) {
        return $memo[$memoKey];
    }

    $nextRowIdx = $rowIdx + 1;
    $nextRow = $diagram[$nextRowIdx];

    $nextSym = TachyonDiagSymbol::tryFrom($nextRow[$beamColIdx]);
    $pathCount = 0;

    if ($nextSym === TachyonDiagSymbol::space) {
        $pathCount = quantumTachyonManifoldHelper($memo, $diagram, $nextRowIdx, $beamColIdx);

    } else if ($nextSym === TachyonDiagSymbol::splitter) {
        $leftRecursion = ($beamColIdx === 0) ? 0 : quantumTachyonManifoldHelper($memo, $diagram, $nextRowIdx, $beamColIdx - 1);
        $rightRecursion = ($beamColIdx === count($nextRow) - 1) ? 0 : quantumTachyonManifoldHelper($memo, $diagram, $rowIdx + 1, $beamColIdx + 1);

        $pathCount = $leftRecursion + $rightRecursion;

    } else {
        throw new Exception("Unexpected symbol '{$nextRow[$beamColIdx]}' at row {$nextRowIdx}, col {$beamColIdx}");
    }

    $memo[$memoKey] = $pathCount;
    return $pathCount;
}

function main(string $inputRPAFN): void
{
    $diagram = importTachyonManifoldDiagram($inputRPAFN);

    $beamSplitCount = parseTachyonManifoldDiagram($diagram);
    echo "Part One: Beam split count: {$beamSplitCount}\n";

    $numTimelines = parseQuantumTachyonManifoldDiagram($diagram);
    echo "Part Two: Quantum timeline count: {$numTimelines}\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
