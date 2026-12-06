<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class VncExposureRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-005';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach ([5900, 5901] as $port) {
            if ($context->hasOpenTcpPort($port)) {
                array_push($result, ...$this->finding('VNC xizmati ochiq', 'high', 'Tunnel yoki VPN orqali kiriting, kuchli parol ishlating', $port, "TCP/$port ochiq."));
            }
        }

        return $result;
    }
}
