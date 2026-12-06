<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('limits notification reads to the signed in user and supports marking all read', function (): void {
    $owner = User::factory()->create(['role' => Role::Auditor]);
    $other = User::factory()->create(['role' => Role::Auditor]);
    $id = (string) Str::uuid();
    DB::table('notifications')->insert([
        'id' => $id,
        'type' => 'App\\Notifications\\FindingStatusChanged',
        'notifiable_type' => User::class,
        'notifiable_id' => $owner->id,
        'data' => json_encode(['title' => 'Holat yangilandi', 'body' => 'Tekshiruv'], JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($owner)->patch("/notifications/{$id}/read")->assertRedirect();
    $this->assertDatabaseHas('notifications', ['id' => $id, 'notifiable_id' => $owner->id]);
    expect(DB::table('notifications')->where('id', $id)->value('read_at'))->not->toBeNull();

    $secondId = (string) Str::uuid();
    DB::table('notifications')->insert([
        'id' => $secondId,
        'type' => 'App\\Notifications\\FindingStatusChanged',
        'notifiable_type' => User::class,
        'notifiable_id' => $other->id,
        'data' => json_encode(['title' => 'Boshqa foydalanuvchi'], JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->actingAs($owner)->patch("/notifications/{$secondId}/read")->assertNotFound();
    $this->actingAs($owner)->patch('/notifications/read-all')->assertRedirect();
    expect(DB::table('notifications')->where('notifiable_id', $owner->id)->whereNull('read_at')->count())->toBe(0)
        ->and(DB::table('notifications')->where('id', $secondId)->value('read_at'))->toBeNull();
});
