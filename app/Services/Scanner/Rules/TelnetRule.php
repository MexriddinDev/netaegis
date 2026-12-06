<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class TelnetRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-001';
    }

    public function evaluate(AssetContext $context): array
    {
        return $context->hasOpenTcpPort(23) ? $this->finding('Telnet xizmati ochiq', 'critical', 'Telnet‘ni o‘chiring, SSH (kalit bilan) dan foydalaning', 23, 'TCP/23 ochiq.') : [];
    }
}
