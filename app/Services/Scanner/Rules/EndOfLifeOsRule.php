<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class EndOfLifeOsRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-ASSET-001';
    }

    public function evaluate(AssetContext $context): array
    {
        $os = $context->asset->os;
        if (! filled($os)) {
            return [];
        }
        foreach (config('netaegis.os_end_of_life', []) as $candidate) {
            if (str_contains(mb_strtolower($os), mb_strtolower($candidate))) {
                return $this->finding('Qo‘llab-quvvatlash muddati tugagan OS', 'high', 'Tizimni qo‘llab-quvvatlanadigan versiyaga yangilang', null, "OS: {$os}.");
            }
        }

        return [];
    }
}
