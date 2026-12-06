<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Audit;
use App\Models\AuditControl;
use App\Models\Control;
use App\Models\User;
use Database\Seeders\ControlSeeder;

it('enforces audit status order and stores final security score when completed', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Audit server', 'type' => 'server', 'ip_address' => '10.24.0.15', 'criticality' => 2, 'environment' => 'production', 'status' => 'active']);
    $audit = Audit::create(['code' => 'AUD-2026-811', 'title' => 'Holat sinovi', 'standard' => 'cis', 'status' => 'planned', 'lead_id' => $auditor->id, 'start_date' => today(), 'end_date' => today()->addWeek()]);
    $audit->assets()->attach($asset->id);

    $this->actingAs($auditor)->patch("/audits/{$audit->id}/status", ['status' => 'reporting'])->assertSessionHasErrors('status');
    $this->patch("/audits/{$audit->id}/status", ['status' => 'in_progress'])->assertRedirect();
    $this->patch("/audits/{$audit->id}/status", ['status' => 'reporting'])->assertRedirect();
    $this->patch("/audits/{$audit->id}/status", ['status' => 'completed'])->assertRedirect()->assertSessionHasNoErrors();

    expect($audit->fresh()->status->value)->toBe('completed')
        ->and($audit->fresh()->final_score)->toBe(100)
        ->and($audit->fresh()->completed_at)->not->toBeNull();
});

it('requires every audit control to be checked before completion', function (): void {
    $this->seed(ControlSeeder::class);
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $audit = Audit::create(['code' => 'AUD-2026-812', 'title' => 'Tugallanmagan', 'standard' => 'cis', 'status' => 'reporting', 'lead_id' => $auditor->id, 'start_date' => today(), 'end_date' => today()->addWeek()]);
    AuditControl::create(['audit_id' => $audit->id, 'control_id' => Control::firstOrFail()->id, 'status' => 'not_checked']);

    $this->actingAs($auditor)->patch("/audits/{$audit->id}/status", ['status' => 'completed'])->assertSessionHasErrors('status');
    expect($audit->fresh()->status->value)->toBe('reporting');
});
