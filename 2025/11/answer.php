<?php
declare(strict_types=1);
define('DEBUG', true);
define('OUTPUT_SERVER_NAME', 'out');
define('DAC_SERVER_NAME', 'dac');
define('FFT_SERVER_NAME', 'fft');

function importServerRack(string $serverRackConnectionsRPAFN): array
{
    try {
        $connLines = file($serverRackConnectionsRPAFN);

        $serverConnections = [];

        foreach ($connLines as $line) {
            [$serverName, $conns] = explode(':', $line);

            $conns = explode(' ', trim($conns));

            $serverConnections[$serverName] = $conns;

        }
        return $serverConnections;

    } catch (Exception $e) {
        echo "Error while reading file '{$serverRackConnectionsRPAFN}': " . $e->getMessage() . PHP_EOL;
        return [];
    }
}

/*
 * Part One
 */
function pathsFromServerToOutput(array &$serverGraph, string $serverName): int
{
    $paths = $serverGraph[$serverName] ?? [];

    if (!count($paths)) {
        return 0;
    }

    if ($paths[0] === OUTPUT_SERVER_NAME) {
        return 1;
    }

    return array_reduce($paths, function ($carry, $path) use ($serverGraph) {
        return $carry + pathsFromServerToOutput($serverGraph, $path);
    }, 0);
}

/*
 * Part Two
 */
function pathsFromServerToOutputViaDacFft(array &$serverGraph, string $startServer) {

    return recursePathsFromServerToOutputViaNodes($serverGraph, $startServer, [DAC_SERVER_NAME, FFT_SERVER_NAME]);
}

function encodeServerPathCacheKey(array $foundServersToVisit, string $serverName): string {
    sort($foundServersToVisit);
    return "#{$serverName}" . implode('', $foundServersToVisit);
}

function recursePathsFromServerToOutputViaNodes(
    array &$serverGraph,
    string $serverName,
    array $serversToVisit, // those server nodes we must visit
    array|null $foundServersToVisit = null,
    array|null &$pathCache = null,
): int
{
    // Number of output paths from a server node given mandatory servers visited.
    if (is_null($pathCache)) {
        $pathCache = []; // ['aaa#dacfft' => 2, 'bbb#dac' => 0, 'ccc#' => 0]
    }
    // Indexed array of those mandatory servers we have visited
    if (is_null($foundServersToVisit)) {
        $foundServersToVisit = []; // ['dac', 'fft']
    }

    if (in_array($serverName, $serversToVisit, true)) {
        $foundServersToVisit = array_unique([...$foundServersToVisit, $serverName]);
    }

    $nextServerNodes = $serverGraph[$serverName] ?? [];
    if (!count($nextServerNodes)) {
        return 0;
    }

    $pathCacheKey = encodeServerPathCacheKey($foundServersToVisit, $serverName);
    if (array_key_exists($pathCacheKey, $pathCache)) {
        return $pathCache[$pathCacheKey];
    }

    // Reached an output node
    if ($nextServerNodes[0] === OUTPUT_SERVER_NAME) {
        return (count($serversToVisit) === count($foundServersToVisit)) ? 1 : 0;
    }

    $numPaths = 0;
    foreach ($nextServerNodes as $server) {
        $numPaths += recursePathsFromServerToOutputViaNodes(
            $serverGraph,
            $server,
            $serversToVisit,
            $foundServersToVisit,
            $pathCache,
        );
    }

    $pathCache[$pathCacheKey] = $numPaths;
    return $numPaths;
}

function main(string $inputRPAFN): void
{
    $serverConnections = importServerRack($inputRPAFN);

    $numOutputPaths = pathsFromServerToOutput($serverConnections, 'you');
    $numOutputPathsViaDacFft = pathsFromServerToOutputViaDacFft($serverConnections, 'svr');

    echo "Part One: Number of paths from 'you' -> 'out': {$numOutputPaths}\n";
    echo "Part Two: Number of paths from 'svr' -> 'out' via 'dac' and 'fft': {$numOutputPathsViaDacFft}\n";
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
