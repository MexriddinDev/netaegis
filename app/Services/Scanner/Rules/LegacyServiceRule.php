<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class LegacyServiceRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-007';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach ([513, 514, 69, 139] as $port) {
            if ($context->hasOpenTcpPort($port)) {
                array_push($result, ...$this->finding('Eskirgan yoki keraksiz tarmoq xizmati', 'medium', 'Xizmatni o‘chiring yoki firewall‘da bloklang', $port, "TCP/$port ochiq."));
            }
        }

        return $result;
    }
}
