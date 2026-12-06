<?php

declare(strict_types=1);

namespace App\Services\Scanner;

final readonly class ScanOptions
{
    /** @param list<int> $ports */
    public function __construct(public array $ports = [22, 80, 443, 445, 3389], public float $timeout = 1.5, public int $concurrency = 20) {}
}
