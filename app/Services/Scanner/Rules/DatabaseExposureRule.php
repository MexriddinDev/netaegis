<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class DatabaseExposureRule extends AbstractRule
{
    private const PORTS = [1433, 1521, 27017, 3306, 5432, 6379, 9200, 11211];

    public function id(): string
    {
        return 'NA-SVC-006';
    }

    public function evaluate(AssetContext $context): array
    {
        if ($context->asset->type === 'database' && ! in_array($context->zone(), ['dmz', 'lan', 'guest'], true)) {
            return [];
        }
        $result = [];
        foreach (self::PORTS as $port) {
            if ($context->hasOpenTcpPort($port)) {
                array_push($result, ...$this->finding('Ma‘lumotlar bazasi porti keraksiz ochiq', 'high', 'Faqat ilova serveridan ruxsat bering, firewall qoidasi qo‘shing', $port, "TCP/$port ochiq."));
            }
        }

        return $result;
    }
}
