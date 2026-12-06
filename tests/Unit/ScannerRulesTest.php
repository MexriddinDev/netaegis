<?php

use App\Models\Asset;
use App\Models\Segment;
use App\Services\Scanner\RuleEngine;
use App\Services\Scanner\Rules\AssetContext;
use App\Services\Scanner\Rules\ClearFtpRule;
use App\Services\Scanner\Rules\DatabaseExposureRule;
use App\Services\Scanner\Rules\EndOfLifeOsRule;
use App\Services\Scanner\Rules\ExcessivePortsRule;
use App\Services\Scanner\Rules\ExpiredTlsCertificateRule;
use App\Services\Scanner\Rules\ExpiringTlsCertificateRule;
use App\Services\Scanner\Rules\HttpManagementRule;
use App\Services\Scanner\Rules\LegacyServiceRule;
use App\Services\Scanner\Rules\LegacySshRule;
use App\Services\Scanner\Rules\MissingClickjackingProtectionRule;
use App\Services\Scanner\Rules\MissingCspRule;
use App\Services\Scanner\Rules\MissingFirmwareRule;
use App\Services\Scanner\Rules\MissingHstsRule;
use App\Services\Scanner\Rules\MissingHttpsRedirectRule;
use App\Services\Scanner\Rules\MissingNosniffRule;
use App\Services\Scanner\Rules\RdpExposureRule;
use App\Services\Scanner\Rules\RuleInterface;
use App\Services\Scanner\Rules\SelfSignedTlsCertificateRule;
use App\Services\Scanner\Rules\SmbExposureRule;
use App\Services\Scanner\Rules\TelnetRule;
use App\Services\Scanner\Rules\TlsHostnameMismatchRule;
use App\Services\Scanner\Rules\VersionDisclosureRule;
use App\Services\Scanner\Rules\VncExposureRule;

function ruleService(int $port, ?string $banner = null): array
{
    return ['port' => $port, 'protocol' => 'tcp', 'state' => 'open', 'banner' => $banner];
}

function ruleContext(string $type = 'server', ?string $os = 'Ubuntu 22.04', ?string $firmware = '1.0', array $services = [], array $metadata = [], ?string $zone = null, array $tags = []): AssetContext
{
    $asset = new Asset(['type' => $type, 'os' => $os, 'firmware_version' => $firmware, 'tags' => $tags]);
    if ($zone !== null) {
        $asset->setRelation('segment', new Segment(['name' => $zone, 'zone' => $zone]));
    }

    return new AssetContext($asset, $services, $metadata);
}

it('keeps every required scanner rule independently detectable and safe on clean context', function (): void {
    $rules = [
        [new TelnetRule, ruleContext(services: [ruleService(23)])],
        [new ClearFtpRule, ruleContext(services: [ruleService(21)])],
        [new SmbExposureRule, ruleContext(services: [ruleService(445)])],
        [new RdpExposureRule, ruleContext(services: [ruleService(3389)])],
        [new VncExposureRule, ruleContext(services: [ruleService(5900), ruleService(5901)])],
        [new DatabaseExposureRule, ruleContext(type: 'workstation', services: [ruleService(3306)])],
        [new LegacyServiceRule, ruleContext(services: [ruleService(513)])],
        [new HttpManagementRule, ruleContext(type: 'router', services: [ruleService(80)])],
        [new LegacySshRule, ruleContext(services: [ruleService(22, 'SSH-1.5-legacy')])],
        [new ExcessivePortsRule, ruleContext(services: array_map(ruleService(...), range(1000, 1015)))],
        [new ExpiredTlsCertificateRule, ruleContext(metadata: ['tls' => [443 => ['expires_at' => now()->subDay()->timestamp]]])],
        [new ExpiringTlsCertificateRule, ruleContext(metadata: ['tls' => [443 => ['expires_at' => now()->addDays(20)->timestamp]]])],
        [new SelfSignedTlsCertificateRule, ruleContext(metadata: ['tls' => [443 => ['self_signed' => true]]])],
        [new TlsHostnameMismatchRule, ruleContext(metadata: ['tls' => [443 => ['hostname_match' => false]]])],
        [new MissingHstsRule, ruleContext(metadata: ['web' => [443 => ['headers' => []]]])],
        [new MissingCspRule, ruleContext(metadata: ['web' => [443 => ['headers' => []]]])],
        [new MissingClickjackingProtectionRule, ruleContext(metadata: ['web' => [443 => ['headers' => []]]])],
        [new MissingNosniffRule, ruleContext(metadata: ['web' => [443 => ['headers' => []]]])],
        [new VersionDisclosureRule, ruleContext(metadata: ['web' => [443 => ['headers' => ['Server' => 'nginx/1.24']]]])],
        [new MissingHttpsRedirectRule, ruleContext(services: [ruleService(80), ruleService(443)])],
        [new EndOfLifeOsRule, ruleContext(os: 'Windows 7')],
        [new MissingFirmwareRule, ruleContext(type: 'router', firmware: null)],
    ];
    $clean = ruleContext(
        os: 'Ubuntu 22.04',
        firmware: '1.0',
        metadata: [
            'tls' => [443 => ['expires_at' => now()->addDays(90)->timestamp, 'self_signed' => false, 'hostname_match' => true]],
            'web' => [443 => ['headers' => [
                'Strict-Transport-Security' => 'max-age=31536000',
                'Content-Security-Policy' => "default-src 'self'; frame-ancestors 'none'",
                'X-Frame-Options' => 'DENY', 'X-Content-Type-Options' => 'nosniff', 'Server' => 'nginx',
            ]], 80 => ['redirects_https' => true]],
        ],
    );

    expect($rules)->toHaveCount(22);
    foreach ($rules as [$rule, $context]) {
        expect($rule)->toBeInstanceOf(RuleInterface::class)
            ->and($rule->evaluate($context))->not->toBeEmpty()
            ->and($rule->evaluate($context)[0]['rule_id'])->toBe($rule->id())
            ->and($rule->evaluate($clean))->toBe([]);
    }
});

it('enforces the scanner rule boundaries for closed ports, port count, database zones and TLS expiry', function (): void {
    $closedTelnet = new AssetContext(new Asset(['type' => 'server']), [['port' => 23, 'protocol' => 'tcp', 'state' => 'closed', 'banner' => null]]);
    $fifteenPorts = ruleContext(services: array_map(ruleService(...), range(1000, 1014)));
    $exposedDatabase = ruleContext(type: 'database', services: [ruleService(3306)], zone: 'dmz');
    $internalDatabase = ruleContext(type: 'database', services: [ruleService(3306)], zone: 'server');
    $expired = ruleContext(metadata: ['tls' => [443 => ['expires_at' => now()->subSecond()->timestamp]]]);

    expect((new TelnetRule)->evaluate($closedTelnet))->toBe([])
        ->and((new ExcessivePortsRule)->evaluate($fifteenPorts))->toBe([])
        ->and((new DatabaseExposureRule)->evaluate($exposedDatabase))->not->toBeEmpty()
        ->and((new DatabaseExposureRule)->evaluate($internalDatabase))->toBe([])
        ->and((new ExpiredTlsCertificateRule)->evaluate($expired))->not->toBeEmpty()
        ->and((new ExpiringTlsCertificateRule)->evaluate($expired))->toBe([]);
});

it('registers all 22 built-in rules in the scan rule engine', function (): void {
    $ports = [21, 23, 80, 139, 443, 445, 513, 514, 5900, 5901, 3389, 3306, 1521, 27017, 5432, 6379, 9200, 11211];
    $services = array_map(fn (int $port): array => ruleService($port), $ports);
    $services[] = ruleService(22, 'SSH-1.5-legacy');
    $metadata = [
        'tls' => [
            443 => ['expires_at' => now()->subDay()->timestamp, 'self_signed' => true, 'hostname_match' => false],
            8443 => ['expires_at' => now()->addDays(15)->timestamp],
        ],
        'web' => [443 => ['headers' => ['Server' => 'nginx/1.24']], 80 => ['redirects_https' => false]],
    ];
    $asset = new Asset(['type' => 'router', 'os' => 'Windows 7', 'firmware_version' => null]);
    $result = app(RuleEngine::class)->evaluate($asset, $services, $metadata);
    $ids = array_values(array_unique(array_column($result, 'rule_id')));

    expect($ids)->toHaveCount(22)
        ->and($ids)->toContain(
            'NA-SVC-001', 'NA-SVC-002', 'NA-SVC-003', 'NA-SVC-004', 'NA-SVC-005', 'NA-SVC-006', 'NA-SVC-007', 'NA-SVC-008', 'NA-SVC-009', 'NA-SVC-010',
            'NA-TLS-001', 'NA-TLS-002', 'NA-TLS-003', 'NA-TLS-004',
            'NA-WEB-001', 'NA-WEB-002', 'NA-WEB-003', 'NA-WEB-004', 'NA-WEB-005', 'NA-WEB-006',
            'NA-ASSET-001', 'NA-ASSET-002',
        );
});
