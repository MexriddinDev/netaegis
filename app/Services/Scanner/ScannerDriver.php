<?php

declare(strict_types=1);

namespace App\Services\Scanner;

use App\Models\Asset;

interface ScannerDriver
{
    /** @param callable(string,string):void $log */
    public function scanTarget(Asset $asset, ScanOptions $options, callable $log): TargetResult;
}
