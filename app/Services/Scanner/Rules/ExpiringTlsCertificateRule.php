<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class ExpiringTlsCertificateRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-TLS-002';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        $threshold = now()->addDays(30)->timestamp;
        foreach (($context->metadata['tls'] ?? []) as $port => $certificate) {
            $expiry = is_array($certificate) ? ($certificate['expires_at'] ?? null) : null;
            if (is_int($expiry) && $expiry >= now()->timestamp && $expiry < $threshold) {
                array_push($result, ...$this->finding('TLS sertifikat tez orada tugaydi', 'medium', 'Sertifikatni avtomatik yangilashni sozlang', (int) $port, 'TLS sertifikatining amal qilishiga 30 kundan kam qoldi.'));
            }
        }

        return $result;
    }
}
