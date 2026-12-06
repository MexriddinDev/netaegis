<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class HttpManagementRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-008';
    }

    public function evaluate(AssetContext $context): array
    {
        return $context->hasOpenTcpPort(80) && in_array($context->asset->type, ['router', 'switch', 'firewall', 'access_point'], true)
            ? $this->finding('Boshqaruv paneli shifrlanmagan (HTTP)', 'medium', 'HTTPS yoqing va HTTP‘ni o‘chiring', 80, 'TCP/80 ochiq.')
            : [];
    }
}
