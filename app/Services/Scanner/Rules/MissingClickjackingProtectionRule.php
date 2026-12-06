<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class MissingClickjackingProtectionRule extends AbstractWebHeaderRule
{
    public function id(): string
    {
        return 'NA-WEB-003';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach ($this->httpsHeaders($context) as $port => $headers) {
            $csp = strtolower($headers['content-security-policy'] ?? '');
            if (! isset($headers['x-frame-options']) && ! str_contains($csp, 'frame-ancestors')) {
                array_push($result, ...$this->finding('Clickjacking himoyasi yo‘q', 'low', 'X-Frame-Options yoki CSP frame-ancestors qo‘shing', $port, 'X-Frame-Options hamda CSP frame-ancestors topilmadi.'));
            }
        }

        return $result;
    }
}
