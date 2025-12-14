<?php
declare(strict_types=1);
define('DEBUG', false);

function importBatteryBanks(string $banksRPAFN): array
{
    try {
        $fileLines = file($banksRPAFN);

        $batteryBanks = array_map(function ($bank) {
            $bank = str_replace("\n", '', $bank);
            return array_map(fn($jolts) => (int)$jolts ,str_split($bank, 1));
        }, $fileLines);

        return $batteryBanks;
    } catch (Exception $e) {
        echo "Error while reading file '{$banksRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

function maxOutputJoltageBatteries(array $batteryBank, int $numMaxBatteries = 2): array
{
    $bankLength = count($batteryBank);
    $maxBatteryJoltages = array_fill(0, $numMaxBatteries, null);

    if ($bankLength < $numMaxBatteries) {
        if (DEBUG) echo "Bank length {$bankLength} < Required max batteries {$numMaxBatteries}";
        return $maxBatteryJoltages;
    }

    foreach ($batteryBank as $idx => $joltage) {
        for ($jdx = 0; $jdx < $numMaxBatteries; $jdx += 1) {
            if (   is_null($maxBatteryJoltages[$jdx])
                || ($joltage > $maxBatteryJoltages[$jdx] && ($bankLength - $idx) >= ($numMaxBatteries - $jdx))
            ) {
                $maxBatteryJoltages[$jdx] = $joltage;
                for ($kdx = $jdx + 1; $kdx < $numMaxBatteries; $kdx += 1) {
                    $maxBatteryJoltages[$kdx] = null;
                }
                // Break to prevent assignation of this battery to subsequent max battery indices
                break;
            }
        }
    }

    return $maxBatteryJoltages;
}

function main(string $inputRPAFN): void
{
    $banks = importBatteryBanks($inputRPAFN);
    
    $outputJoltages = [];
    
    foreach ($banks as $bank) {
        $maxBatteriesForBankPartOne = maxOutputJoltageBatteries($bank, 2);
        $maxBatteriesForBankPartTwo = maxOutputJoltageBatteries($bank, 12);
    
        $outputJoltagesPartOne[] = (int)implode($maxBatteriesForBankPartOne); // casts [null, null] to zero as desired
        $outputJoltagesPartTwo[] = (int)implode($maxBatteriesForBankPartTwo);
    }
    
    echo "Part One: Total output Joltage: " . array_sum($outputJoltagesPartOne) . PHP_EOL;
    echo "Part Two: Total output Joltage: " . array_sum($outputJoltagesPartTwo) . PHP_EOL;
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
