<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

abstract class AbstractRule implements RuleInterface
{
    /** @return list<array{rule_id:string,title:string,severity:string,recommendation:string,port:?int,evidence:string,id:string}> */
    protected function finding(string $title, string $severity, string $recommendation, ?int $port, string $evidence): array
    {
        return [[
            'rule_id' => $this->id(), 'id' => $this->id(), 'title' => $title,
            'severity' => $severity, 'recommendation' => $recommendation, 'port' => $port, 'evidence' => $evidence,
        ]];
    }
}
