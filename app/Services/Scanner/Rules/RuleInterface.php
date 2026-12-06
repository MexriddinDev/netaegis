<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

interface RuleInterface
{
    public function id(): string;

    /** @return list<array{rule_id:string,title:string,severity:string,recommendation:string,port:?int,evidence:string,id:string}> */
    public function evaluate(AssetContext $context): array;
}
