<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\AssetService;
use App\Models\Finding;
use App\Models\User;

it('shows asset services and active findings on the inventory detail page', function (): void {
    $manager = User::factory()->create(['role' => Role::Manager]);
    $asset = Asset::create(['name' => 'Detail Router', 'type' => 'router', 'ip_address' => '10.30.0.8', 'criticality' => 4, 'environment' => 'production', 'status' => 'active']);
    AssetService::create(['asset_id' => $asset->id, 'port' => 443, 'protocol' => 'tcp', 'state' => 'open', 'service' => 'https', 'first_seen_at' => now(), 'last_seen_at' => now()]);
    $finding = Finding::create(['code' => 'VULN-2026-6103', 'title' => 'HTTPS sarlavhasi', 'description' => 'Tavsif', 'recommendation' => 'Sarlavha kiriting.', 'severity' => 'low', 'status' => 'confirmed', 'source' => 'scan', 'reporter_id' => $manager->id]);
    $finding->assets()->attach($asset->id, ['detected_at' => now()]);

    $this->actingAs($manager)->get("/assets/{$asset->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Assets/Show', false)->where('asset.id', $asset->id)->has('asset.services', 1)->has('asset.findings', 1)->where('canScan', false));
});

it('keeps the topology route ahead of the asset detail binding', function (): void {
    $user = User::factory()->create(['role' => Role::Manager]);
    $this->actingAs($user)->get('/assets/topology')->assertOk()
        ->assertInertia(fn ($page) => $page->component('Assets/Topology', false));
});
