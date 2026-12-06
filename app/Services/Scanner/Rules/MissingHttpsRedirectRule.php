<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class MissingHttpsRedirectRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-WEB-006';
    }

    public function evaluate(AssetContext $context): array
    {
        $redirects = $context->metadata['web'][80]['redirects_https'] ?? false;

        return $context->hasOpenTcpPort(80) && $context->hasOpenTcpPort(443) && ! $redirects
            ? $this->finding('HTTP dan HTTPS ga yo‘naltirish yo‘q', 'medium', 'HTTP so‘rovlarini HTTPS ga 301 yo‘naltiring', 80, 'TCP/80 va TCP/443 ochiq, ammo HTTP javobi HTTPS manziliga yo‘naltirmadi.')
            : [];
    }
}
