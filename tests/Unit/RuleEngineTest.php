<?php

use App\Models\Asset;
use App\Models\Segment;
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

it('flags SMB on generic servers but exempts designated file servers outside exposed zones', function (): void {
    $serverZone = new Segment(['name' => 'Serverlar', 'zone' => 'server']);
    $services = [['port' => 445, 'protocol' => 'tcp', 'state' => 'open', 'banner' => null]];
    $genericServer = new Asset(['type' => 'server', 'tags' => ['server']]);
    $fileServer = new Asset(['type' => 'server', 'tags' => ['server', 'file_server']]);
    $fileServer->setRelation('segment', $serverZone);
    $exposedFileServer = new Asset(['type' => 'server', 'tags' => ['server', 'FILE_SERVER']]);
    $exposedFileServer->setRelation('segment', new Segment(['name' => 'Ofis', 'zone' => 'lan']));

    expect(array_column(app(RuleEngine::class)->evaluate($genericServer, $services), 'rule_id'))->toContain('NA-SVC-003')
        ->and(array_column(app(RuleEngine::class)->evaluate($fileServer, $services), 'rule_id'))->not->toContain('NA-SVC-003')
        ->and(array_column(app(RuleEngine::class)->evaluate($exposedFileServer, $services), 'rule_id'))->toContain('NA-SVC-003');
});

it('flags database services on non-database assets and databases in exposed zones', function (): void {
    $dmz = new Segment(['name' => 'DMZ', 'zone' => 'dmz']);
    $services = [['port' => 3306, 'protocol' => 'tcp', 'state' => 'open', 'banner' => null]];
    $workstation = new Asset(['type' => 'workstation']);
    $exposedDatabase = new Asset(['type' => 'database']);
    $exposedDatabase->setRelation('segment', $dmz);
    $internalDatabase = new Asset(['type' => 'database']);
    $internalDatabase->setRelation('segment', new Segment(['name' => 'Serverlar', 'zone' => 'server']));

    expect(array_column(app(RuleEngine::class)->evaluate($workstation, $services), 'rule_id'))->toContain('NA-SVC-006')
        ->and(array_column(app(RuleEngine::class)->evaluate($exposedDatabase, $services), 'rule_id'))->toContain('NA-SVC-006')
        ->and(array_column(app(RuleEngine::class)->evaluate($internalDatabase, $services), 'rule_id'))->not->toContain('NA-SVC-006');
});
