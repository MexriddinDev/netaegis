<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class MissingFirmwareRule extends AbstractRule
{
    private const NETWORK_TYPES = ['router', 'switch', 'firewall', 'access_point'];

    public function id(): string
    {
        return 'NA-ASSET-002';
    }

    public function evaluate(AssetContext $context): array
    {
        return in_array($context->asset->type, self::NETWORK_TYPES, true) && blank($context->asset->firmware_version)
            ? $this->finding('Firmware versiyasi noma‘lum', 'low', 'Firmware versiyasini aniqlang va inventarga kiriting', null, 'Inventarda firmware versiyasi yo‘q.')
            : [];
    }
}
