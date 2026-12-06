<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class TlsHostnameMismatchRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-TLS-004';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach (($context->metadata['tls'] ?? []) as $port => $certificate) {
            if (is_array($certificate) && ($certificate['hostname_match'] ?? true) === false) {
                array_push($result, ...$this->finding('TLS sertifikat nomi mos emas', 'low', 'Sertifikatni to‘g‘ri hostname yoki IP uchun qayta chiqaring', (int) $port, 'Sertifikat aktiv hostname yoki IP manziliga mos kelmadi.'));
            }
        }

        return $result;
    }
}
