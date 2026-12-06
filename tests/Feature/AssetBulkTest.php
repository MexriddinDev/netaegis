<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Segment;
use App\Models\User;

it('moves selected assets into a segment in one bulk operation', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $segment = Segment::create(['name' => 'DMZ test', 'zone' => 'dmz']);
    $assets = collect(['10.40.0.1', '10.40.0.2'])->map(fn ($ip, $index) => Asset::create(['name' => 'Host '.$index, 'type' => 'server', 'ip_address' => $ip, 'criticality' => 3, 'environment' => 'production', 'status' => 'active']));
    $assetIds = $assets->pluck('id')->all();

    $this->actingAs($auditor)->post('/assets/bulk', ['asset_ids' => $assetIds, 'action' => 'move_segment', 'segment_id' => $segment->id])->assertRedirect()->assertSessionHasNoErrors();
    expect(Asset::whereIn('id', $assetIds)->where('segment_id', $segment->id)->count())->toBe(2);
});

it('requires a recorded authorization basis and confirmation before bulk scan access', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Host', 'type' => 'server', 'ip_address' => '10.40.0.3', 'criticality' => 3, 'environment' => 'production', 'status' => 'active']);

    $this->actingAs($auditor)->post('/assets/bulk', ['asset_ids' => [$asset->id], 'action' => 'authorize_scan', 'authorization_note' => ''])->assertSessionHasErrors(['authorization_note', 'authorization_confirmed']);
    $this->actingAs($auditor)->post('/assets/bulk', ['asset_ids' => [$asset->id], 'action' => 'authorize_scan', 'authorization_note' => 'IT rahbari yozma ruxsati', 'authorization_confirmed' => true])->assertRedirect()->assertSessionHasNoErrors();
    expect($asset->fresh()->scan_authorized)->toBeTrue()->and($asset->fresh()->authorized_by)->toBe($auditor->id);
});

it('blocks engineers from running asset bulk actions', function (): void {
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $asset = Asset::create(['name' => 'Host', 'type' => 'server', 'ip_address' => '10.40.0.4', 'criticality' => 3, 'environment' => 'production', 'status' => 'active']);

    $this->actingAs($engineer)->post('/assets/bulk', ['asset_ids' => [$asset->id], 'action' => 'revoke_scan'])->assertForbidden();
});
