<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

final class ExcessivePortsRule extends AbstractRule
{
    public function id(): string
    {
        return 'NA-SVC-010';
    }

    public function evaluate(AssetContext $context): array
    {
        $count = count($context->openTcpPorts);

        return $count > 15 ? $this->finding('Hujum yuzasi juda katta', 'medium', 'Keraksiz portlarni yoping', null, $count.' ta TCP port ochiq.') : [];
    }
}
