<?php

use App\Enums\Role;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('lets engineers read reports but prevents report generation', function (): void {
    Storage::fake('local');
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $report = Report::create(['type' => 'executive', 'format' => 'pdf', 'title' => 'Hisobot', 'options' => [], 'path' => 'reports/test.pdf', 'status' => 'ready', 'generated_by' => $engineer->id]);
    Storage::disk('local')->put($report->path, '%PDF demo');

    $this->actingAs($engineer)->get('/reports')->assertOk()->assertInertia(fn ($page) => $page->where('canCreate', false));
    $this->get('/reports/create')->assertForbidden();
    $this->get('/reports/'.$report->id.'/download')->assertOk();
    $this->get('/reports/'.$report->id.'/preview')->assertOk();
});

it('lets managers create reports and makes generation links available', function (): void {
    $manager = User::factory()->create(['role' => Role::Manager]);

    $this->actingAs($manager)->get('/reports')->assertOk()->assertInertia(fn ($page) => $page->where('canCreate', true));
    $this->get('/reports/create')->assertOk();
});

it('lets managers read the operations pages while keeping changes restricted', function (): void {
    $manager = User::factory()->create(['role' => Role::Manager]);

    $this->actingAs($manager)->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
        ->has('riskyAssets')
        ->has('audits')
        ->has('recentScans')
    );
    $this->get('/findings')->assertOk();
    $this->get('/reports')->assertOk();
    $this->get('/assets')->assertOk()->assertInertia(fn ($page) => $page->where('canManage', false));
    $this->get('/assets/topology')->assertOk();
    $this->get('/audits')->assertOk();
    $this->get('/scans')->assertOk();
    $this->get('/scans/create')->assertForbidden();
    $this->post('/assets', [])->assertForbidden();
    $this->post('/audits', [])->assertForbidden();
    $this->post('/scans', [])->assertForbidden();
    $this->get('/search?q=server')->assertOk()->assertJsonStructure(['assets', 'findings', 'audits']);
});

it('prevents a user from changing their own role', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->put('/users/'.$admin->id, [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => Role::Engineer->value,
        'is_active' => true,
    ])->assertSessionHasErrors('role');

    expect($admin->fresh()->role)->toBe(Role::Admin);
});

it('supports user status changes and archives deleted users without losing audit references', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $target = User::factory()->create(['role' => Role::Engineer]);

    $this->actingAs($admin)->patch('/users/'.$target->id.'/status', ['is_active' => false])->assertRedirect();
    expect($target->fresh()->is_active)->toBeFalse();

    $this->delete('/users/'.$target->id)->assertRedirect('/users');
    expect(User::find($target->id))->toBeNull()
        ->and(User::withTrashed()->find($target->id)?->trashed())->toBeTrue();
});

it('renders the user management page with login dates and role controls', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $target = User::factory()->create(['name' => 'Zzz Target', 'role' => Role::Manager, 'last_login_at' => now()]);

    $this->actingAs($admin)->get('/users')->assertOk()->assertInertia(fn ($page) => $page
        ->where('currentUserId', $admin->id)
        ->has('users.data', 2)
        ->where('users.data.1.id', $target->id)
        ->where('users.data.1.role', 'manager')
        ->has('users.data.1.last_login_at')
    );
});

it('prevents an administrator from deactivating or deleting their own account', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->patch('/users/'.$admin->id.'/status', ['is_active' => false])->assertSessionHasErrors('is_active');
    $this->delete('/users/'.$admin->id)->assertSessionHasErrors('user');
    expect($admin->fresh()->is_active)->toBeTrue()
        ->and($admin->fresh()->trashed())->toBeFalse();
});
