<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class MissingNosniffRule extends AbstractWebHeaderRule
{
    public function id(): string
    {
        return 'NA-WEB-004';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach ($this->httpsHeaders($context) as $port => $headers) {
            if (strtolower($headers['x-content-type-options'] ?? '') !== 'nosniff') {
                array_push($result, ...$this->finding('MIME sniffing himoyasi yo‘q', 'low', 'X-Content-Type-Options: nosniff sarlavhasini qo‘shing', $port, 'X-Content-Type-Options: nosniff topilmadi.'));
            }
        }

        return $result;
    }
}
