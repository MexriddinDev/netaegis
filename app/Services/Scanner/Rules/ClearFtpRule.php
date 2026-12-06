<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class ClearFtpRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-002';
    }

    public function evaluate(AssetContext $context): array
    {
        return $context->hasOpenTcpPort(21) ? $this->finding('Shifrlanmagan FTP xizmati', 'high', 'SFTP yoki FTPS ga o‘ting, anonim kirishni taqiqlang', 21, 'TCP/21 ochiq.') : [];
    }
}
