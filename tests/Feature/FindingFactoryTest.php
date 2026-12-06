<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\User;
use App\Services\FindingFactory;

it('deduplicates the same rule finding and attaches newly discovered assets', function (): void {
    $reporter = User::factory()->create(['role' => Role::Auditor]);
    $first = Asset::create(['name' => 'WEB-A', 'type' => 'web_app', 'ip_address' => '10.31.0.1', 'criticality' => 3, 'environment' => 'production', 'status' => 'active']);
    $second = Asset::create(['name' => 'WEB-B', 'type' => 'web_app', 'ip_address' => '10.31.0.2', 'criticality' => 2, 'environment' => 'production', 'status' => 'active']);
    $data = ['rule_id' => 'NA-SVC-001', 'title' => 'Telnet xizmati ochiq', 'description' => 'TCP/23 ochiq', 'recommendation' => 'Telnet’ni o‘chiring', 'severity' => 'critical', 'source' => 'scan'];
    $factory = app(FindingFactory::class);
    $one = $factory->record($data, $first, $reporter, 23, 'TCP/23');
    $two = $factory->record($data, $second, $reporter, 23, 'TCP/23');
    expect($one->id)->toBe($two->id)->and(Finding::count())->toBe(1)->and($two->assets()->count())->toBe(2);
});
