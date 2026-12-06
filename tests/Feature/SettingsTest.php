<?php

use App\Enums\Role;
use App\Models\Finding;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\FindingAssignedNotification;
use App\Services\SettingService;

it('persists scan, SLA, organization, and email notification settings', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $payload = [
        'org_name' => 'NetAegis Sinov', 'allow_public_scan' => false,
        'sla_days' => ['critical' => 2, 'high' => 6, 'medium' => 25, 'low' => 80],
        'scan_mode' => 'real', 'scan_concurrency' => 12, 'scan_timeout' => 3.5, 'email_notifications' => true,
    ];

    $this->actingAs($admin)->patch('/settings', $payload)->assertRedirect();

    expect(app(SettingService::class)->get('org_name'))->toBe('NetAegis Sinov')
        ->and(app(SettingService::class)->get('scan_mode'))->toBe('real')
        ->and(app(SettingService::class)->get('scan_concurrency'))->toBe(12)
        ->and(app(SettingService::class)->get('scan_timeout'))->toBe(3.5)
        ->and(app(SettingService::class)->get('email_notifications'))->toBeTrue();
    $this->get('/settings')->assertOk()->assertInertia(fn ($page) => $page
        ->where('settings.scan_mode', 'real')
        ->where('settings.email_notifications', true)
        ->where('settings.sla_days.critical', 2)
    );
    expect(Setting::count())->toBe(7);
});

it('uses email channels only when email notifications are enabled', function (): void {
    $user = User::factory()->create();
    $notification = new FindingAssignedNotification(new Finding);

    expect($notification->via($user))->toBe(['database']);
    app(SettingService::class)->put('email_notifications', true);
    expect($notification->via($user))->toBe(['database', 'mail']);
});
