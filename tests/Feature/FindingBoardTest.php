<?php

use App\Enums\Role;
use App\Models\Finding;
use App\Models\User;

it('renders only active workflow findings on the repair board', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $createFinding = static fn (string $code, string $status) => Finding::create([
        'code' => $code,
        'title' => 'Sinov '.$status,
        'description' => 'Tavsif',
        'recommendation' => 'Tuzatish',
        'severity' => 'high',
        'status' => $status,
        'source' => 'manual',
        'reporter_id' => $auditor->id,
    ]);
    $active = $createFinding('VULN-2026-8111', 'confirmed');
    $createFinding('VULN-2026-8112', 'closed');

    $this->actingAs($auditor)->get('/findings/board')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Findings/Board', false)->has('findings', 1)->where('findings.0.id', $active->id));
});
