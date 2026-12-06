<?php

use App\Models\Asset;
use App\Services\Scanner\RealDriver;
use App\Services\Scanner\ScanOptions;

it('performs a TCP connect against an explicitly authorized local test listener', function (): void {
    $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    expect($server)->toBeResource();
    $address = stream_socket_get_name($server, false);
    $port = (int) substr(strrchr($address, ':'), 1);
    $asset = new Asset(['name' => 'Loopback Test', 'ip_address' => '127.0.0.1', 'scan_authorized' => true]);
    $result = app(RealDriver::class)->scanTarget($asset, new ScanOptions([$port], 0.5), fn () => null);
    fclose($server);
    expect($result->reachable)->toBeTrue()->and($result->services[0]['port'])->toBe($port);
});
