<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\User;
use App\Services\FindingFactory;
use App\Services\SecurityScore;

it('deduplicates the same rule finding and attaches newly discovered assets', function (): void {
    $reporter = User::factory()->create(['role' => Role::Auditor]);
    $first = Asset::create(['name' => 'WEB-A', 'type' => 'web_app', 'ip_address' => '10.31.0.1', 'criticality' => 3, 'environment' => 'production', 'status' => 'active']);
    $second = Asset::create(['name' => 'WEB-B', 'type' => 'web_app', 'ip_address' => '10.31.0.2', 'criticality' => 2, 'environment' => 'production', 'status' => 'active']);
    $data = ['rule_id' => 'NA-SVC-001', 'title' => 'Telnet xizmati ochiq', 'description' => 'TCP/23 ochiq', 'recommendation' => 'Telnet‘ni o‘chiring', 'severity' => 'critical', 'source' => 'scan'];
    $factory = app(FindingFactory::class);
    $one = $factory->record($data, $first, $reporter, 23, 'TCP/23');
    $two = $factory->record($data, $second, $reporter, 23, 'TCP/23');
    expect($one->id)->toBe($two->id)->and(Finding::count())->toBe(1)->and($two->assets()->count())->toBe(2);
});

it('automatically closes a remediated finding after a clean rescan and improves the score', function (): void {
    $reporter = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Remediated Host', 'type' => 'server', 'ip_address' => '10.32.0.1', 'criticality' => 5, 'environment' => 'production', 'status' => 'active']);
    $finding = app(FindingFactory::class)->record(['rule_id' => 'NA-SVC-002', 'title' => 'Eski SSH versiyasi', 'recommendation' => 'SSH yangilang.', 'severity' => 'high', 'source' => 'scan'], $asset, $reporter, 22, 'SSH-2.0-old');
    $finding->update(['status' => 'retest']);
    $before = app(SecurityScore::class)->calculate();

    app(FindingFactory::class)->resolveMissing($finding, $asset);

    expect($finding->fresh()->status)->toBe('closed')
        ->and($finding->fresh()->closed_at)->not->toBeNull()
        ->and($finding->assets()->first()?->pivot?->resolved_at)->not->toBeNull()
        ->and(app(SecurityScore::class)->calculate())->toBeGreaterThan($before);
});
