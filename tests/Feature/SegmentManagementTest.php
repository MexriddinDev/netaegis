<?php

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Segment;
use App\Models\User;

it('allows auditors to create valid segments', function () {
    $auditor = User::factory()->create(['role' => Role::Auditor]);

    $this->actingAs($auditor)->post('/segments', [
        'name' => 'Test DMZ', 'zone' => 'dmz', 'cidr' => '10.20.0.0/24', 'vlan_id' => 20,
    ])->assertRedirect();

    expect(Segment::where('name', 'Test DMZ')->where('zone', 'dmz')->exists())->toBeTrue();
});

it('keeps engineers from changing segments', function () {
    $engineer = User::factory()->create(['role' => Role::Engineer]);

    $this->actingAs($engineer)->post('/segments', [
        'name' => 'Unauthorized', 'zone' => 'lan',
    ])->assertForbidden();
});

it('prevents deleting a segment while assets use it', function () {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $segment = Segment::create(['name' => 'Office', 'zone' => 'lan']);
    Asset::create(['name' => 'Office server', 'type' => 'server', 'segment_id' => $segment->id, 'criticality' => 3, 'environment' => 'production', 'status' => 'active']);

    $this->actingAs($auditor)->delete("/segments/{$segment->id}")->assertUnprocessable();
    expect($segment->fresh())->not->toBeNull();
});

it('exports the activity journal as a UTF-8 CSV for administrators', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    ActivityLog::create(['user_id' => $admin->id, 'action' => 'asset.created', 'properties' => ['name' => 'Server'], 'created_at' => now()]);

    $response = $this->actingAs($admin)->get('/activity/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($response->streamedContent())->toContain('Foydalanuvchi');
});
