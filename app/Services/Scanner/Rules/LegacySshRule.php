<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class LegacySshRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-009';
    }

    public function evaluate(AssetContext $context): array
    {
        foreach ($context->services as $service) {
            if (($service['protocol'] ?? null) === 'tcp' && ($service['state'] ?? null) === 'open' && (int) ($service['port'] ?? 0) === 22 && str_starts_with((string) ($service['banner'] ?? ''), 'SSH-1.')) {
                return $this->finding('Eskirgan SSH protokoli (v1)', 'high', 'SSH v2 ga o‘ting', 22, 'SSH banneri SSH-1 bilan boshlanadi.');
            }
        }

        return [];
    }
}
