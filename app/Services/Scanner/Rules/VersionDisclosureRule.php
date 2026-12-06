<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class VersionDisclosureRule extends AbstractWebHeaderRule
{
    public function id(): string
    {
        return 'NA-WEB-005';
    }

    public function evaluate(AssetContext $context): array
    {
        $result = [];
        foreach ($this->httpsHeaders($context) as $port => $headers) {
            foreach (['server', 'x-powered-by'] as $headerName) {
                if (isset($headers[$headerName]) && preg_match('/\d+(?:\.\d+)+/', $headers[$headerName])) {
                    array_push($result, ...$this->finding('Dastur versiyasi oshkor bo‘lyapti', 'low', 'Server va X-Powered-By versiya ma‘lumotini yashiring', $port, $headerName.': '.$headers[$headerName]));
                    break;
                }
            }
        }

        return $result;
    }
}
