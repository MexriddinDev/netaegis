<?php

declare(strict_types=1);

namespace App\Services\Scanner\Rules;

use App\Models\Asset;

final readonly class AssetContext
{
    /** @var list<int> */
    public array $openTcpPorts;

    /** @param list<array{port:int,protocol:string,state:string,banner:?string}> $services
     *  @param array<string,mixed> $metadata */
    public function __construct(public Asset $asset, public array $services, public array $metadata = [])
    {
        $this->openTcpPorts = collect($services)
            ->where('protocol', 'tcp')
            ->where('state', 'open')
            ->pluck('port')
            ->map(static fn ($port): int => (int) $port)
            ->unique()
            ->values()
            ->all();
    }

    public function hasOpenTcpPort(int $port): bool
    {
        return in_array($port, $this->openTcpPorts, true);
    }

    public function zone(): ?string
    {
        return $this->asset->segment?->zone;
    }
}
