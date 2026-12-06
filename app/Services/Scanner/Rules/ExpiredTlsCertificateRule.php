<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class ExpiredTlsCertificateRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-TLS-001';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach (($context->metadata['tls'] ?? []) as $port => $certificate) {
            $expiry = is_array($certificate) ? ($certificate['expires_at'] ?? null) : null;
            if (is_int($expiry) && $expiry < now()->timestamp) {
                array_push($result, ...$this->finding('TLS sertifikat muddati tugagan', 'high', 'Sertifikatni yangilang', (int) $port, 'TLS sertifikati amal qilish muddati tugagan.'));
            }
        }

        return $result;
    }
}
