<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class SelfSignedTlsCertificateRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-TLS-003';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach (($context->metadata['tls'] ?? []) as $port => $certificate) {
            if (is_array($certificate) && ($certificate['self_signed'] ?? false) === true) {
                array_push($result, ...$this->finding('O‘z-o‘zidan imzolangan TLS sertifikati', 'medium', 'Ishonchli CA sertifikatiga almashtiring', (int) $port, 'Sertifikat issuer va subject qiymatlari bir xil.'));
            }
        }

        return $result;
    }
}
