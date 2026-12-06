<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\User;

it('renders inventory on the network map and persists authorized layout changes', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Map Server', 'type' => 'server', 'ip_address' => '10.20.0.15', 'criticality' => 4, 'environment' => 'production', 'status' => 'active', 'map_x' => 30, 'map_y' => 45]);

    $this->actingAs($auditor)->get('/assets/topology')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Assets/Topology', false)->has('assets', 1)->where('assets.0.id', $asset->id));
    $this->patch('/assets/topology/positions', ['positions' => [['id' => $asset->id, 'x' => 72, 'y' => 84]]])->assertRedirect();
    expect($asset->fresh()->map_x)->toBe(72.0)->and($asset->fresh()->map_y)->toBe(84.0);
});

it('does not allow managers to save network layout positions', function (): void {
    $manager = User::factory()->create(['role' => Role::Manager]);
    $asset = Asset::create(['name' => 'Readonly Server', 'type' => 'server', 'ip_address' => '10.20.0.16', 'criticality' => 3, 'environment' => 'production', 'status' => 'active']);

    $this->actingAs($manager)->patch('/assets/topology/positions', ['positions' => [['id' => $asset->id, 'x' => 1, 'y' => 2]]])->assertForbidden();
});
