<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\User;

it('searches assets, findings and audits for the command palette', function (): void {
    $user = User::factory()->create(['role' => Role::Manager]);
    $asset = Asset::create(['name' => 'Core Router', 'type' => 'router', 'ip_address' => '10.10.0.1', 'criticality' => 4, 'environment' => 'production', 'status' => 'active']);
    $finding = Finding::create(['code' => 'VULN-2026-9991', 'title' => 'Core Router Telnet', 'description' => 'Tavsif', 'recommendation' => 'Telnetni o‘chiring', 'severity' => 'critical', 'status' => 'new', 'source' => 'manual', 'reporter_id' => $user->id]);

    $this->actingAs($user)->getJson('/search?q=Core%20Router')
        ->assertOk()
        ->assertJsonPath('assets.0.id', $asset->id)
        ->assertJsonPath('findings.0.id', $finding->id)
        ->assertJsonPath('audits', []);
    $this->getJson('/search?q=x')->assertOk()->assertExactJson(['assets' => [], 'findings' => [], 'audits' => []]);
});
