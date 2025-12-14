<?php
declare(strict_types=1);
define('DEBUG', false);

function importMachineManualLines(string $machineManualsRPAFN): array
{
    try {
        $manualLines = file($machineManualsRPAFN, FILE_IGNORE_NEW_LINES);
        return $manualLines;

    } catch (Exception $e) {
        echo "Error while reading file '{$machineManualsRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

class Machine
{
    private $lightTarget = [];
    private $buttonWiring = [];
    private $joltageTarget = [];

    function __construct(string $inputLine)
    {
        foreach (explode(' ', $inputLine) as $bracket) {
            if (strlen($bracket) < 2) {
                throw new Exception("Unable to handle manual bracket format '{$inputLine}'");
            }

            switch ($bracket[0]) {
                case '[':
                    $bracketContents = str_split(substr($bracket, 1, -1));
                    foreach ($bracketContents as $lightOnOffChar) {
                        $this->lightTarget[] = ($lightOnOffChar === '.') ? 0 : 1;
                    }
                    break;
                case '(':
                    $bracketContents = explode(',', substr($bracket, 1, -1));
                    $button = array_map(fn($b) => (int)$b, $bracketContents);
                    $this->buttonWiring[] = $button;
                    break;
                case '{':
                    $bracketContents = explode(',', substr($bracket, 1, -1));
                    $this->joltageTarget = array_map(fn($j) => (int)$j, $bracketContents);
                    break;
                default:
                    throw new Exception("Unable to handle manual bracket format '{$inputLine}'");
            }
        }
    }

    /* Part One
     * The question states find "the fewest button presses"
     * Since pushing any button an even number of times leaves the light array state unchanged,
     *  this is equivalent to the number of different buttons pressed (2^N combinations for N buttons).
     */
    public function fewestLightButtonPressesPartOne(): int
    {
        $fewestButtonPressesFound = PHP_INT_MAX;

        $lightState = array_fill(0, count($this->lightTarget), 0); // all lights off
        $btnsRemaining = range(0, count($this->buttonWiring) - 1); // indices into button wiring array
        $numBtnsPressed = 0;

        $this->recurseFewestLightButtonPresses($lightState, $btnsRemaining, $numBtnsPressed, $fewestButtonPressesFound);

        return $fewestButtonPressesFound; // mutated by recursion helper
    }

    private function recurseFewestLightButtonPresses(
        array $lightState,
        array $btnsRemainingSortedAsc,
        int $numButtonsPressed,
        int &$fewestButtonPressesFound,
    ): bool
    {
        $distance = $this->lightStatePatternDistance($lightState, $this->lightTarget);
        if ($distance === 0) {
            $fewestButtonPressesFound = $numButtonsPressed;
            return true;
        }

        /* No match so far.
         * Since we are only searching for a single solution, and since
         *  any subsequent match will consist of at least ($numButtonsPressed + 1) buttons. Break.
         */
        if (($numButtonsPressed + 1) >= $fewestButtonPressesFound) {
            return false;
        }

        foreach ($btnsRemainingSortedAsc as $btnWiringIndex) {
            // We have already considered all permutations with lower button indxes active.
            $nextBtnsRemaining = array_filter($btnsRemainingSortedAsc, fn($b) => $b > $btnWiringIndex);
            $nextNumButtonsPressed = $numButtonsPressed + 1;

            $wiring = $this->buttonWiring[$btnWiringIndex];

            $nextLightState = $lightState;
            foreach ($wiring as $lightIndex) {
                $nextLightState[$lightIndex] = (int)(!$nextLightState[$lightIndex]);
            }

            $newTopResult = $this->recurseFewestLightButtonPresses(
                $nextLightState,
                $nextBtnsRemaining,
                $nextNumButtonsPressed,
                $fewestButtonPressesFound,
            );
            /* Match found at current recursion level.
             * Since we are only searching for a single solution we're done.
             *  e.g. if wiring presses [0, 1, 3] gives the desired output, no need to test [0, 1, 4]
             */
            if ($newTopResult === true) {
                break;
            }
        }
        return false;
    }

    private function lightStatePatternDistance(array &$state, array &$target): int
    {
        $dist = 0;
        foreach ($state as $idx => $lightVal) {
            $dist += abs($lightVal - $target[$idx]);
        }
        return $dist;
    }

    /* Part Two
     * Ideally, we want to solve the following linear equation, minimising the sum (a1 + a2 + ...) such that; a_i ∈ N
     * [.##.]    (3)        (1,3)            (2)        (2,3)            (0,2)            (0,1)           {3,5,4,7}
     *
     *        a_0(x_3) + a_1(x_1 + x_3) + a_2(x_2) + a_3(x_2 + x_3) + a_4(x_0 + x_2) + a_5(x_0 + x_1)  =  3*x_0 + 5*x_1 + 4*x_2 + 7*x_3
     *
     * Solve Ax = b where:
     *  - Buttons matrix (A) has columns [0,0,0,1], [0,1,0,1], [0,0,1,0], ...
     *  - Button presses vector (x)
     *  - Jolts vector (b) contains target joltages: [3,5,4,7]
     *
     * This is (apparently) integer linear programming, rather than plain linear algebra.
     */

    /* Rather than import a linear algebra library adapt a bifurcate/halve solution from:
     * https://old.reddit.com/r/adventofcode/comments/1pk87hl/2025_day_10_part_2_bifurcate_your_way_to_victory/
     * Runtime ~9sec for test input.
     */
    public function fewestJoltageButtonPressesPartTwo(): int
    {
        $goal = $this->joltageTarget;
        if ($this->joltageAllZero($goal)) {
            return 0;
        }

        $buttonImpactVectors = $this->buildButtonImpactVectors();
        $permCosts = $this->buildButtonPermutationsAndCosts($buttonImpactVectors);

        $memo = [];
        return $this->findFewestPressesPartTwo($goal, $permCosts, $memo);
    }
    
    private function encodeJoltageVectorKey(array $v): string
    {
        return implode(',', $v);
    }

    private function joltageAllZero(array $state): bool
    {
        return max($state) === 0;
    }

    private function buildButtonImpactVectors(): array
    {
        $numCounters = count($this->joltageTarget);

        $impacts = []; // [[0,0,0,1], [0,1,0,1], ...]

        foreach ($this->buttonWiring as $button) {
            $incrementalImpact = array_fill(0, $numCounters, 0);

            foreach ($button as $idx) {
                $incrementalImpact[$idx] += 1;
            }
            $impacts[] = $incrementalImpact;
        }
        return $impacts;
    }

    /**
     * Generate an associative array:
     *  key(vector) => ['vec' => int[], 'cost' => int]
     * where vec is the increment achieved by pressing some subset of buttons once each,
     * and cost is the minimum number of buttons used to reach that (joltage) state
     *   (pressing each button only once)
     */
    private function buildButtonPermutationsAndCosts(
        array &$buttonImpactVectors,
        int $depth = 0,
        int $startIdx = 0,
        array|null $vec = null,
        array|null &$perms = null,
    ): array
    {
        if (is_null($vec)) {
            $vec = array_fill(0, count($buttonImpactVectors[0]), 0);
        }
        if (is_null($perms)) {
            $perms = [
                $this->encodeJoltageVectorKey($vec) => ['vec' => $vec, 'cost' => 0],
            ];
        }

        for ($i = $startIdx; $i < count($buttonImpactVectors); $i++) {
            $impact = $buttonImpactVectors[$i];
    
            $newVec = $vec;
            foreach ($impact as $j => $joltageIncrement) {
                $newVec[$j] += $joltageIncrement;
            }

            $newCost = $depth + 1;
            $key = $this->encodeJoltageVectorKey($newVec);

            // Found a way to reach this state pressing fewer buttons
            if (!isset($perms[$key]) || $newCost < $perms[$key]['cost']) {
                $perms[$key] = ['vec' => $newVec, 'cost' => $newCost];
            }

            $this->buildButtonPermutationsAndCosts(
                $buttonImpactVectors,
                $depth + 1,
                $i + 1,
                $newVec,
                $perms,
            );
        }
        return $perms;
    }

    function findFewestPressesPartTwo(array $goal, array &$permCosts, array &$memo): int
    {
        $goalKey = $this->encodeJoltageVectorKey($goal);
        if (isset($memo[$goalKey])) {
            return $memo[$goalKey];
        }

        // Goal reached
        if ($this->joltageAllZero($goal)) {
            $memo[$goalKey] = 0;
            return 0;
        }

        $best = PHP_INT_MAX;
        $numJoltageLevels = count($goal);

        foreach ($permCosts as ['vec' => $joltageIncrement, 'cost' => $cost]) {
            /* Accept a value if the following conditions are met for all i:
             *  - inc[i] <= goal[i]
             *  - parity matches so that (goal[i] - inc[i]) is divisible by 2
             * This allows us to set a new goal of half the current one.
             */
            $ok = true;
            for ($i = 0; $i < $numJoltageLevels; $i++) {
                if ($joltageIncrement[$i] > $goal[$i]) {
                    $ok = false;
                    break;
                }
                if (($joltageIncrement[$i] & 1) !== ($goal[$i] & 1)) {
                    $ok = false;
                    break;
                }
            }
            if (!$ok) {
                continue;
            }

            $nextGoal = $goal;
            for ($i = 0; $i < $numJoltageLevels; $i++) {
                $nextGoal[$i] = intdiv($goal[$i] - $joltageIncrement[$i], 2);
            }

            $sub = $this->findFewestPressesPartTwo($nextGoal, $permCosts, $memo);

            if ($sub < PHP_INT_MAX) {
                $candidate = $cost + 2 * $sub;
                $best = min($candidate, $best);
            }
        }

        $memo[$goalKey] = $best;
        return $best;
    }
}

function main(string $inputRPAFN): void
{
    $machineLines = importMachineManualLines($inputRPAFN);

    $lightBtnPressSum = 0;
    $joltageBtnPressSum = 0;

    foreach ($machineLines as $idx => $line) {
        $machine = new Machine($line);

        $numLightBtnButtons = $machine->fewestLightButtonPressesPartOne();
        $numJoltageBtnButtons = $machine->fewestJoltageButtonPressesPartTwo();

        $lightBtnPressSum += $numLightBtnButtons;
        $joltageBtnPressSum += $numJoltageBtnButtons;

        if (DEBUG) {
            echo <<< EOF
            
            ------------------------------------
            Manual {$idx}
            ------------------------------------
            Fewest light button presses: {$numLightBtnButtons}
            Fewest joltage button presses: {$numJoltageBtnButtons}
            ------------------------------------


            EOF;
        }
    }
    echo "Part One: Sum of (light) buttons pressed: {$lightBtnPressSum}\n";
    echo "Part Two: Sum of (joltage) buttons pressed: {$joltageBtnPressSum}\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
