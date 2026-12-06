<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class SmbExposureRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-003';
    }

    public function evaluate(AssetContext $context): array
    {
        $tags = array_map(static fn ($tag): string => mb_strtolower((string) $tag), $context->asset->tags ?? []);
        $isFileServer = in_array('file_server', $tags, true);
        $exposedZone = in_array($context->zone(), ['lan', 'guest', 'dmz'], true);

        return $context->hasOpenTcpPort(445) && (! $isFileServer || $exposedZone)
            ? $this->finding('SMB xizmati keraksiz ochiq', 'high', 'SMBv1‘ni o‘chiring, SMB imzosini yoqing, kirishni cheklang', 445, 'TCP/445 ochiq.')
            : [];
    }
}
