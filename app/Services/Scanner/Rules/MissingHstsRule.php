<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class MissingHstsRule extends AbstractWebHeaderRule
{
    public function id(): string
    {
        return 'NA-WEB-001';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach ($this->httpsHeaders($context) as $port => $headers) {
            if (! isset($headers['strict-transport-security'])) {
                array_push($result, ...$this->finding('HSTS sarlavhasi yo‘q', 'low', 'Strict-Transport-Security sarlavhasini qo‘shing', $port, 'HTTPS javobida HSTS sarlavhasi topilmadi.'));
            }
        }

        return $result;
    }
}
