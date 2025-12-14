<?php
declare(strict_types=1);

enum RotationDirection: string {
    case left = 'L';
    case right = 'R';
}

class ElfSafe
{
    public const int DIAL_INITIAL_POS = 50;
    public const int DIAL_MIN_VALUE = 0;
    public const int DIAL_MAX_VALUE = 99;
    public const int DIAL_MODULUS = self::DIAL_MAX_VALUE + 1;
    
    private array $rawRotations;
    private int $dialPosition;
    private int $passwordCounter;
    private int $passwordCounter434C;
    
    public function __construct() {
        $this->init();
    }

    public function init(): void
    {
        $this->rawRotations = [];
        $this->dialPosition = self::DIAL_INITIAL_POS;
        $this->passwordCounter = 0;
        $this->passwordCounter434C = 0;
    }

    public function getPassword(): int
    {
        return $this->passwordCounter;
    }

    public function getPassword0x434C(): int
    {
        return $this->passwordCounter434C;
    }

    public function rotateDial(string $rotation): void
    {
        $matches = [];
        if (!preg_match('/^([RL])(\d+)$/', $rotation, $matches)) {
            throw new Exception("Unable to parse rotation: '{$rotation}'");
        }

        $rotationDirection = RotationDirection::tryFrom($matches[1]);
        if ($rotationDirection === null) {
            throw new Exception("Invalid rotation direction: {$matches[1]}");
        }

        $filteredMagnitude = filter_var($matches[2], FILTER_VALIDATE_INT);
        if ($filteredMagnitude === false) {
            throw new Exception("Invalid rotation magnitude: {$filteredMagnitude}");
        }
        // Allow multiple rotations (e.g. magnitude >= 100)
        if ($filteredMagnitude < 0) {
            throw new Exception("Invalid negative magnitude");
        }

        $this->rawRotations[] = $rotation;
        $this->handleRotation($rotationDirection, $filteredMagnitude);
    }

    private function handleRotation(RotationDirection $rotationDir, int $rotationMagnitude): void
    {
        if ($rotationMagnitude === 0) {
            return;
        }

        $magnitude = $rotationMagnitude;
        while ($magnitude >= self::DIAL_MODULUS) {
            $magnitude -= self::DIAL_MODULUS;
            $this->passwordCounter434C += 1;
        }

        if ($magnitude) {
            $prevDialPosition = $this->dialPosition;
    
            switch ($rotationDir) {
                case RotationDirection::right:
                    $this->dialPosition = ($this->dialPosition + $magnitude) % self::DIAL_MODULUS;
                    // This single comparison covers all complexities of the left branch check
                    if ($this->dialPosition < $prevDialPosition) {
                        $this->passwordCounter434C += 1;
                    }
                    break;
                case RotationDirection::left:
                    $this->dialPosition = ($this->dialPosition - $magnitude + self::DIAL_MODULUS) % self::DIAL_MODULUS;
                    if (   $this->dialPosition === 0
                        || $prevDialPosition !== 0 && $this->dialPosition > $prevDialPosition
                    ) {
                        $this->passwordCounter434C += 1;
                    }
                    break;
            }
        }

        /* Dial position finished at zero. Update simple count */
        if ($this->dialPosition === self::DIAL_MIN_VALUE) {
            $this->passwordCounter += 1;
        }
    }
}

function main(string $inputRPAFN): void
{
    $elfSafe = new ElfSafe();

    foreach(file($inputRPAFN) as $rotation) {
        $elfSafe->rotateDial($rotation);
    }

    echo 'Part One: Secret password: ' . $elfSafe->getPassword() . PHP_EOL;
    echo 'Part Two: Secret password 0x434C encoding: ' . $elfSafe->getPassword0x434C() . PHP_EOL;
}

$t1UnixSec = microtime(true);

main('input.txt');

$t2UnixSec = microtime(true);
$executionTimeMs = ($t2UnixSec - $t1UnixSec) * 1000;
echo 'Execution time: ' . number_format($executionTimeMs, 2, '.', '') . " ms\n";
