<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class RdpExposureRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-004';
    }

    public function evaluate(AssetContext $context): array
    {
        return $context->hasOpenTcpPort(3389) ? $this->finding('RDP to‘g‘ridan-to‘g‘ri ochiq', 'high', 'VPN orqali kirish, NLA va MFA yoqing', 3389, 'TCP/3389 ochiq.') : [];
    }
}
