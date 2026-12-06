<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class MissingCspRule extends AbstractWebHeaderRule
{
    public function id(): string
    {
        return 'NA-WEB-002';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach ($this->httpsHeaders($context) as $port => $headers) {
            if (($headers['content-security-policy'] ?? '') === '') {
                array_push($result, ...$this->finding('Content-Security-Policy sarlavhasi yo‘q', 'low', 'Veb-ilovaga mos CSP siyosatini sozlang', $port, 'HTTPS javobida CSP sarlavhasi topilmadi.'));
            }
        }

        return $result;
    }
}
