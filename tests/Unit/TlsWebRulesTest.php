<?php

use App\Models\Asset;
use App\Services\Scanner\RuleEngine;

it('evaluates TLS certificate and HTTP security-header checks from scan evidence', function (): void {
    $asset = new Asset(['type' => 'web_app', 'hostname' => 'portal.internal']);
    $services = [
        ['port' => 80, 'protocol' => 'tcp', 'state' => 'open', 'banner' => null],
        ['port' => 443, 'protocol' => 'tcp', 'state' => 'open', 'banner' => null],
    ];
    $metadata = [
        'tls' => [443 => ['expires_at' => now()->addDays(10)->timestamp, 'self_signed' => true, 'hostname_match' => false]],
        'web' => [
            80 => ['status' => 200, 'headers' => [], 'redirects_https' => false],
            443 => ['status' => 200, 'headers' => ['server' => 'nginx/1.18.0', 'content-security-policy' => 'default-src self'], 'redirects_https' => false],
        ],
    ];

    $rules = array_column(app(RuleEngine::class)->evaluate($asset, $services, $metadata), 'rule_id');
    expect($rules)->toContain('NA-TLS-002', 'NA-TLS-003', 'NA-TLS-004', 'NA-WEB-001', 'NA-WEB-003', 'NA-WEB-004', 'NA-WEB-005', 'NA-WEB-006')
        ->and($rules)->not->toContain('NA-TLS-001', 'NA-WEB-002');
});

it('detects expired TLS certificates separately from certificates nearing expiry', function (): void {
    $asset = new Asset(['type' => 'web_app']);
    $result = app(RuleEngine::class)->evaluate($asset, [], ['tls' => [443 => ['expires_at' => now()->subDay()->timestamp, 'self_signed' => false, 'hostname_match' => true]]]);

    expect(array_column($result, 'rule_id'))->toContain('NA-TLS-001')->not->toContain('NA-TLS-002');
});
