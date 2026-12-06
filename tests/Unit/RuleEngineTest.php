<?php

use App\Models\Asset;
use App\Services\Scanner\RuleEngine;

it('detects unsafe services, excessive open ports, end-of-life systems and missing firmware', function (): void {
    $asset = new Asset(['type' => 'router', 'os' => 'Windows 7 Embedded', 'firmware_version' => null]);
    $services = array_map(fn (int $port): array => ['port' => $port, 'protocol' => 'tcp', 'state' => 'open', 'banner' => $port === 22 ? 'SSH-1.5-test' : null], [21, 22, 23, 80, 443, 445, 3389, 5900, 3306, 8080, 8000, 8888, 9000, 9001, 9002, 9003]);
    $findings = app(RuleEngine::class)->evaluate($asset, $services);
    $rules = array_column($findings, 'rule_id');
    expect($rules)->toContain('NA-SVC-001', 'NA-SVC-002', 'NA-SVC-003', 'NA-SVC-004', 'NA-SVC-005', 'NA-SVC-006', 'NA-SVC-008', 'NA-SVC-009', 'NA-SVC-010', 'NA-ASSET-001', 'NA-ASSET-002');
});

it('does not raise the telnet rule for a closed TCP port', function (): void {
    $asset = new Asset(['type' => 'server']);
    $findings = app(RuleEngine::class)->evaluate($asset, [['port' => 23, 'protocol' => 'tcp', 'state' => 'closed', 'banner' => null]]);
    expect(array_column($findings, 'rule_id'))->not->toContain('NA-SVC-001');
});
