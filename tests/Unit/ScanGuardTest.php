<?php

use App\Models\Asset;
use App\Services\ScanGuard;
use Illuminate\Validation\ValidationException;

function guardedAsset(string $ip, bool $authorized = true): Asset
{
    return new Asset(['ip_address' => $ip, 'scan_authorized' => $authorized]);
}

it('accepts authorized private IPv4 addresses', function (): void {
    app(ScanGuard::class)->authorize(guardedAsset('10.10.20.5'));
    app(ScanGuard::class)->authorize(guardedAsset('127.0.0.1'));
    expect(true)->toBeTrue();
});

it('blocks unauthorized assets and forbidden address ranges', function (Asset $asset): void {
    app(ScanGuard::class)->authorize($asset);
})->with([
    [fn () => guardedAsset('10.1.2.3', false)],
    [fn () => guardedAsset('169.254.1.1')],
    [fn () => guardedAsset('0.0.0.0')],
])->throws(ValidationException::class);

it('only scans public IP addresses when the setting is enabled', function (): void {
    config(['netaegis.allow_public_scan' => false]);
    expect(fn () => app(ScanGuard::class)->authorize(guardedAsset('8.8.8.8')))->toThrow(ValidationException::class);
    config(['netaegis.allow_public_scan' => true]);
    app(ScanGuard::class)->authorize(guardedAsset('8.8.8.8'));
    expect(true)->toBeTrue();
});
