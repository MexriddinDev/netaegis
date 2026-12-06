<?php

declare(strict_types=1);

namespace App\Services\Scanner;

use App\Models\Asset;
use App\Services\ScanGuard;

final class SimulatedDriver implements ScannerDriver
{
    public function __construct(private readonly ScanGuard $guard) {}

    public function scanTarget(Asset $asset, ScanOptions $options, callable $log): TargetResult
    {
        $this->guard->authorize($asset);
        $profiles = [
            'server' => [22, 80, 443, 445, 3389], 'router' => [22, 23, 80, 443], 'switch' => [22, 23, 80, 443],
            'firewall' => [22, 80, 443], 'access_point' => [22, 23, 80, 443], 'database' => [22, 3306, 5432],
            'camera' => [23, 80, 554], 'web_app' => [80, 443], 'workstation' => [135, 445, 3389],
        ];
        if (config('netaegis.simulation_delay', true)) {
            usleep(random_int(800000, 2400000));
        }
        $ports = $profiles[$asset->type] ?? [80, 443];
        $services = [];
        foreach ($ports as $port) {
            $open = match ($port) {
                23 => $asset->id % 3 === 0, 445 => $asset->id % 2 === 0, 3389 => $asset->id % 4 === 0, default => true
            };
            if (! $open || ! in_array($port, $options->ports, true)) {
                continue;
            }
            $services[] = ['port' => $port, 'protocol' => 'tcp', 'state' => 'open', 'service' => [22 => 'ssh', 23 => 'telnet', 80 => 'http', 443 => 'https', 445 => 'smb', 3306 => 'mysql', 5432 => 'postgresql', 3389 => 'rdp', 554 => 'rtsp'][$port] ?? null, 'banner' => $port === 23 ? 'login:' : null];
            $log('success', "Simulyatsiya: TCP/$port ochiq.");
        }

        $hasHttps = collect($services)->contains(fn (array $service): bool => $service['port'] === 443);
        $metadata = ['tls' => [], 'web' => []];
        if ($hasHttps) {
            $metadata['tls'][443] = ['expires_at' => now()->addDays($asset->id % 4 === 0 ? 12 : 180)->timestamp, 'self_signed' => $asset->id % 5 === 0, 'hostname_match' => $asset->id % 7 !== 0];
            $headers = [];
            if ($asset->id % 2 === 0) {
                $headers['strict-transport-security'] = 'max-age=31536000';
            }
            if ($asset->id % 3 !== 0) {
                $headers['content-security-policy'] = "default-src 'self'; frame-ancestors 'none'";
            }
            if ($asset->id % 4 !== 0) {
                $headers['x-content-type-options'] = 'nosniff';
            }
            if ($asset->id % 3 === 0) {
                $headers['server'] = 'nginx/1.18.0';
            }
            $metadata['web'][443] = ['status' => 200, 'headers' => $headers, 'redirects_https' => false];
        }
        if (collect($services)->contains(fn (array $service): bool => $service['port'] === 80)) {
            $metadata['web'][80] = ['status' => 200, 'headers' => [], 'redirects_https' => false];
        }

        return new TargetResult(true, $services, $metadata);
    }
}
