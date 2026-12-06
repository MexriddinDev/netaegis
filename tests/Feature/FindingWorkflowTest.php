<?php

use App\Enums\Role;
use App\Models\Finding;
use App\Models\User;
use App\Notifications\FindingStatusChangedNotification;
use App\Services\FindingWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

function workflowFinding(User $reporter, ?int $assignee = null, string $status = 'new'): Finding
{
    static $sequence = 0;

    return Finding::create(['code' => sprintf('VULN-2026-%04d', ++$sequence), 'title' => 'Sinov zaifligi', 'description' => 'Tavsif', 'recommendation' => 'Tuzatish', 'severity' => 'high', 'status' => $status, 'source' => 'manual', 'reporter_id' => $reporter->id, 'assignee_id' => $assignee]);
}

it('allows an auditor to confirm and records an audit trail', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $finding = workflowFinding($auditor);
    app(FindingWorkflow::class)->transition($finding, 'confirmed', $auditor);
    expect($finding->fresh()->status)->toBe('confirmed')->and($finding->comments()->where('type', 'status_change')->count())->toBe(1);
    expect($auditor->notifications()->count())->toBe(0);
});

it('requires reasons and rejects transitions from unauthorized roles', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $finding = workflowFinding($auditor);
    expect(fn () => app(FindingWorkflow::class)->transition($finding, 'false_positive', $auditor))->toThrow(ValidationException::class)
        ->and(fn () => app(FindingWorkflow::class)->transition($finding, 'confirmed', $engineer))->toThrow(AuthorizationException::class);
});

it('tracks retest closure and reopening', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $finding = workflowFinding($auditor, $engineer->id, 'confirmed');
    $workflow = app(FindingWorkflow::class);
    $workflow->transition($finding, 'in_progress', $engineer);
    expect($auditor->notifications()->where('type', FindingStatusChangedNotification::class)->count())->toBe(1);
    $workflow->transition($finding, 'retest', $engineer, 'Tuzatish bajarildi.');
    $workflow->transition($finding, 'closed', $auditor, 'Tekshiruv muvaffaqiyatli.');
    expect($finding->fresh()->closed_at)->not->toBeNull();
    $workflow->transition($finding, 'confirmed', $auditor, 'Qayta aniqlandi.');
    expect($finding->fresh()->closed_at)->toBeNull()->and($finding->fresh()->reopened_count)->toBe(1);
});
