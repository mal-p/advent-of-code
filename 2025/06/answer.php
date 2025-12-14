<?php
declare(strict_types=1);
define('DEBUG', false);

function importCephalopodMathWorksheet(string $worksheetRPAFN): array
{
    /* Array shape:
     * [
     *     'inputs' => ['123', ' 45', '  6'], // can be right OR left padded
     *     'operator' => '*',
     *     'colWidth' => 3,
     * ]
     */
    $questions = [];

    try {
        $worksheetLines = file($worksheetRPAFN, FILE_IGNORE_NEW_LINES);

        $numNumericInputLines = null;

        /* Find operators line.
         * Parse it first to get column widths (since operator is always right-padded)
         */
        foreach ($worksheetLines as $lineIdx => $line) {
            if (!in_array($line[0], ['+', '*'], true)) {
                continue;
            }

            $numNumericInputLines = $lineIdx;

            $matches = [];
            $pregMatchResult = preg_match_all(
                '/([+\*])( +)/',
                $line,
                $matches,
                PREG_SET_ORDER,
            );
    
            if (!$pregMatchResult) {
                throw new Exception('Failed to parse operators input line. Check format matches');
            }
    
            foreach ($matches as $match) {
                $operator = $match[1];
                $colWidth = strlen($match[2]);
    
                $questions[] = [
                    'inputs' => [],
                    'operator' => $operator,
                    'colWidth' => $colWidth,
                ];
            }
        }

        if (is_null($numNumericInputLines)) {
            throw new Exception('Missing operators input line. Check format matches');
        }

        $numQuestions = count($questions);
        $questions[$numQuestions - 1]['colWidth'] += 1; // fix final column width

        for ($i = 0; $i < $numNumericInputLines; $i++) {
            $line = $worksheetLines[$i];

            $strPos = 0;
            // Push input i for each question
            for ($qIdx = 0; $qIdx < $numQuestions; $qIdx++) {
                ['colWidth' => $colWidth] = $questions[$qIdx];

                $questions[$qIdx]['inputs'][] = substr($line, $strPos, $colWidth);

                $strPos = $strPos + $colWidth + 1;
            }
        }

        return $questions;

    } catch (Exception $e) {
        echo "Error while reading file '{$worksheetRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

function completeCephalopodMathWorksheet(array &$questions): int
{
    $solutionsSum = 0;
    
    for ($idx = 0; $idx < count($questions); $idx++) {
        ['operator' => $op, 'inputs' => $inputs] = $questions[$idx];

        if (DEBUG) echo "Solving problem {$idx}: " . implode(" {$op} ", $inputs) . ' => ';
        
        $problemSolution = 0;
        switch ($op) {
            case '*':
                $problemSolution = array_reduce($inputs, function ($carry, $input) {
                    $carry *= (int)$input;
                    return $carry;
                }, 1);
                break;
            case '+':
                $problemSolution = array_reduce($inputs, function ($carry, $input) {
                    $carry += (int)$input;
                    return $carry;
                }, 0);
                break;
            default:
                echo "Unsupported operator '{$op}'\n";
        }

        if (DEBUG) echo "solution: {$problemSolution}\n";
        $solutionsSum += $problemSolution;
    }

    return $solutionsSum;
}

function mapBase10IntArrayToBaseCephalopod(array &$questions): void
{
    for ($idx = 0; $idx < count($questions); $idx++) {
        ['inputs' => $inputs] = $questions[$idx];

        if (DEBUG) echo "Map base10 inputs: " . implode(", ", $inputs) . ' => ';

        $outputs = [];

        foreach ($inputs as $input) {
            $digitChars = str_split($input);
            foreach ($digitChars as $digIdx => $digit) {
                /* Cephalopod math is written right-to-left BUT all operators are commutative,
                 *  so we can push output operands left-to-right without issue.
                 */
                if ($digit !== ' ') {
                    if (!isset($outputs[$digIdx])) {
                        $outputs[$digIdx] = '';
                    }
                    $outputs[$digIdx] .= $digit;
                }
            }
        }
        if (DEBUG) echo implode(', ', $outputs) . PHP_EOL;

        $questions[$idx]['inputs'] = $outputs;
    }
}

function main(string $inputRPAFN): void
{
    $questions = importCephalopodMathWorksheet($inputRPAFN);

    $solutionSum = completeCephalopodMathWorksheet($questions);
    echo "Part One: Base10 solution: {$solutionSum}\n";

    mapBase10IntArrayToBaseCephalopod($questions);
    $solutionSum = completeCephalopodMathWorksheet($questions);
    echo "Part Two: Base Cephalopod solution: {$solutionSum}\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
