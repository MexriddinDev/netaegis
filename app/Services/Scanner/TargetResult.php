<?php

declare(strict_types=1);

namespace App\Services\Scanner;

final readonly class TargetResult
{
    /** @param list<array{port:int,protocol:string,state:string,service:?string,banner:?string}> $services */
    public function __construct(public bool $reachable, public array $services = [], public array $metadata = []) {}
}
