<?php

use App\Console\Commands\CheckSlaCommand;
use App\Enums\Role;
use App\Models\Finding;
use App\Models\RiskAcceptance;
use App\Models\User;

function riskFinding(User $reporter, User $engineer): Finding
{
    return Finding::create(['code' => 'VULN-2026-7181', 'title' => 'Xavf so‘rovi sinovi', 'description' => 'Tavsif', 'recommendation' => 'Tuzatish', 'severity' => 'high', 'status' => 'confirmed', 'source' => 'manual', 'reporter_id' => $reporter->id, 'assignee_id' => $engineer->id]);
}

it('lets an assigned engineer request and an administrator approve risk acceptance', function (): void {
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $admin = User::factory()->create(['role' => Role::Admin]);
    $finding = riskFinding($admin, $engineer);

    $this->actingAs($engineer)->post("/findings/{$finding->id}/risk-acceptances", ['justification' => 'Tizimni hozir yangilash xizmatni uzadi; alohida tarmoq segmenti bilan vaqtincha himoyalangan.', 'expires_at' => today()->addDays(30)->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
    $acceptance = RiskAcceptance::firstOrFail();
    $this->actingAs($admin)->post("/risk-acceptances/{$acceptance->id}/decision", ['decision' => 'approved', 'decision_note' => 'Vaqtinchalik chora tasdiqlandi.'])->assertRedirect()->assertSessionHasNoErrors();

    expect($finding->fresh()->status)->toBe('risk_accepted')
        ->and($acceptance->fresh()->status)->toBe('approved');
});

it('expires approved risk acceptance and returns the finding to confirmed', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $finding = riskFinding($admin, $engineer);
    $finding->update(['status' => 'risk_accepted']);
    $acceptance = RiskAcceptance::create(['finding_id' => $finding->id, 'justification' => 'Vaqtinchalik qabul', 'requested_by' => $engineer->id, 'approved_by' => $admin->id, 'status' => 'approved', 'expires_at' => today()]);

    app(CheckSlaCommand::class)->handle();

    expect($acceptance->fresh()->status)->toBe('expired')
        ->and($finding->fresh()->status)->toBe('confirmed')
        ->and($finding->comments()->where('type', 'system')->exists())->toBeTrue()
        ->and($engineer->notifications()->count())->toBe(1);
});

it('rejects risk approval by non-administrators', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $finding = riskFinding($admin, $engineer);
    $acceptance = RiskAcceptance::create(['finding_id' => $finding->id, 'justification' => 'So‘rov uchun asos yozilgan.', 'requested_by' => $engineer->id, 'status' => 'pending', 'expires_at' => today()->addDays(15)]);

    $this->actingAs($engineer)->post("/risk-acceptances/{$acceptance->id}/decision", ['decision' => 'approved'])->assertForbidden();
});
