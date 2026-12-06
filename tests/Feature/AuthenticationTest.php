<?php

use App\Models\User;

it('requires authentication for the dashboard', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('builds live dashboard metrics and thirty-day chart data', function (): void {
    $user = User::factory()->create(['role' => 'auditor']);
    $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Dashboard', false)
        ->has('metrics.score')
        ->has('trend', 30)
        ->has('severity', 5)
        ->has('dueSoonCount')
        ->has('recentActivity')
        ->has('recentScans')
        ->has('myFindings')
    );
});

it('persists profile settings and requires the current password to change credentials', function (): void {
    $user = User::factory()->create(['password' => 'current-password', 'theme' => 'system']);
    $this->actingAs($user)->patch('/profile/theme', ['theme' => 'dark'])->assertRedirect();
    expect($user->fresh()->theme)->toBe('dark');
    $this->patch('/profile', ['name' => 'Updated User', 'position' => 'Auditor', 'phone' => '123'])->assertRedirect();
    expect($user->fresh()->name)->toBe('Updated User');
    $this->patch('/profile', ['name' => 'Updated User', 'password' => 'NewPassword#123', 'password_confirmation' => 'NewPassword#123'])->assertSessionHasErrors('current_password');
});

it('allows active users to login and rejects inactive users', function (): void {
    $active = User::factory()->create(['email' => 'auditor@example.test', 'password' => 'secret', 'role' => 'auditor']);
    $this->post('/login', ['email' => $active->email, 'password' => 'secret'])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($active);
    $this->assertDatabaseHas('activity_logs', ['user_id' => $active->id, 'action' => 'auth.login']);
    auth()->logout();
    $inactive = User::factory()->create(['email' => 'inactive@example.test', 'password' => 'secret', 'is_active' => false]);
    $this->from('/login')->post('/login', ['email' => $inactive->email, 'password' => 'secret'])->assertSessionHasErrors('email');
    $this->assertDatabaseHas('activity_logs', ['user_id' => $inactive->id, 'action' => 'auth.login_failed']);
    $this->post('/login', ['email' => 'missing@example.test', 'password' => 'invalid'])->assertSessionHasErrors('email');
    $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login_failed', 'subject_id' => null]);
});
