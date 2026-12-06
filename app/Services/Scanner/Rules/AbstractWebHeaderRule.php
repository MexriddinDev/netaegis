<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

abstract class AbstractWebHeaderRule extends AbstractRule
{
    /** @return array<int,array<string,string>> */
    protected function httpsHeaders(AssetContext $context): array
    {
        $result = [];
        foreach (($context->metadata['web'] ?? []) as $port => $response) {
            if (! in_array((int) $port, [443, 8443, 9443], true) || ! is_array($response)) {
                continue;
            }
            $headers = is_array($response['headers'] ?? null) ? $response['headers'] : [];
            $result[(int) $port] = array_change_key_case($headers, CASE_LOWER);
        }

        return $result;
    }
}
