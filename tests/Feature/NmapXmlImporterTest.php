<?php

use App\Models\Asset;
use App\Services\Scanner\Import\NmapXmlImporter;
use Illuminate\Validation\ValidationException;

it('imports known Nmap XML hosts and lists unknown addresses', function (): void {
    $asset = Asset::create(['name' => 'Imported Host', 'type' => 'server', 'ip_address' => '10.50.0.7', 'criticality' => 3, 'environment' => 'production', 'status' => 'active']);
    $xml = '<nmaprun><host><address addr="10.50.0.7" addrtype="ipv4"/><ports><port protocol="tcp" portid="22"><state state="open"/><service name="ssh" product="OpenSSH" version="9"/></port></ports></host><host><address addr="10.50.0.8" addrtype="ipv4"/><ports/></host></nmaprun>';
    $result = app(NmapXmlImporter::class)->parse($xml);
    expect($result['hosts'])->toHaveCount(1)
        ->and($result['hosts'][0]['asset']->id)->toBe($asset->id)
        ->and($result['hosts'][0]['services'][0]['service'])->toBe('ssh')
        ->and($result['unknown_ips'])->toBe(['10.50.0.8']);
});

it('rejects XML external entity declarations', function (): void {
    $xml = '<!DOCTYPE x [<!ENTITY file SYSTEM "file:///etc/passwd">]><nmaprun>&file;</nmaprun>';
    app(NmapXmlImporter::class)->parse($xml);
})->throws(ValidationException::class);
