<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Audit;
use App\Models\AuditControl;
use App\Models\Control;
use App\Models\User;
use Database\Seeders\ControlSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('creates audits with the full active control checklist', function (): void {
    $this->seed(ControlSeeder::class);
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Sinov server', 'type' => 'server', 'ip_address' => '10.22.0.5', 'criticality' => 3, 'environment' => 'development', 'status' => 'active']);
    $response = $this->actingAs($auditor)->post('/audits', [
        'title' => 'Ichki tarmoq auditi', 'standard' => 'cis', 'lead_id' => $auditor->id, 'start_date' => today()->toDateString(),
        'end_date' => today()->addDays(10)->toDateString(), 'asset_ids' => [$asset->id],
    ]);
    $response->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('audits', ['title' => 'Ichki tarmoq auditi', 'status' => 'planned']);
    $this->assertDatabaseCount('audit_controls', 46);
});

it('requires evidence when a checklist item is non-compliant', function (): void {
    $this->seed(ControlSeeder::class);
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $audit = Audit::create(['code' => 'AUD-2026-001', 'title' => 'Sinov', 'standard' => 'cis', 'status' => 'planned', 'lead_id' => $auditor->id, 'start_date' => today(), 'end_date' => today()->addDay()]);
    $control = Control::firstOrFail();
    $auditControl = AuditControl::create(['audit_id' => $audit->id, 'control_id' => $control->id, 'status' => 'not_checked']);
    $this->actingAs($auditor)->patch("/audit-controls/{$auditControl->id}", ['status' => 'non_compliant'])->assertSessionHasErrors('note');
});

it('creates a linked finding from a non-compliant control and audit asset', function (): void {
    $this->seed(ControlSeeder::class);
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Tekshiruv serveri', 'type' => 'server', 'ip_address' => '10.22.0.6', 'criticality' => 3, 'environment' => 'development', 'status' => 'active']);
    $audit = Audit::create(['code' => 'AUD-2026-002', 'title' => 'Checklist sinovi', 'standard' => 'cis', 'status' => 'in_progress', 'lead_id' => $auditor->id, 'start_date' => today(), 'end_date' => today()->addDay()]);
    $audit->assets()->attach($asset->id);
    $control = Control::firstOrFail();
    $auditControl = AuditControl::create(['audit_id' => $audit->id, 'control_id' => $control->id, 'status' => 'non_compliant', 'note' => 'Tekshiruvda talab bajarilmagani aniqlandi.']);

    $this->actingAs($auditor)->post("/audit-controls/{$auditControl->id}/findings", ['asset_ids' => [$asset->id]])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('findings', ['audit_control_id' => $auditControl->id, 'audit_id' => $audit->id, 'source' => 'checklist']);
    $this->assertDatabaseHas('finding_asset', ['asset_id' => $asset->id]);
    expect($auditControl->fresh()->finding_id)->not->toBeNull();
});

it('stores private evidence files against an audit control', function (): void {
    Storage::fake('local');
    $this->seed(ControlSeeder::class);
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $audit = Audit::create(['code' => 'AUD-2026-003', 'title' => 'Dalil sinovi', 'standard' => 'cis', 'status' => 'in_progress', 'lead_id' => $auditor->id, 'start_date' => today(), 'end_date' => today()->addDay()]);
    $auditControl = AuditControl::create(['audit_id' => $audit->id, 'control_id' => Control::firstOrFail()->id, 'status' => 'compliant']);

    $this->actingAs($auditor)->post("/audit-controls/{$auditControl->id}/evidence", ['file' => UploadedFile::fake()->create('firewall-evidence.txt', 2, 'text/plain')])->assertRedirect()->assertSessionHasNoErrors();

    $attachment = $auditControl->attachments()->firstOrFail();
    expect($attachment->original_name)->toBe('firewall-evidence.txt');
    Storage::disk('local')->assertExists($attachment->path);
});
