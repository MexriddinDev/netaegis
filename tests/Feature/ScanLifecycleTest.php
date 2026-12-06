<?php

use App\Enums\Role;
use App\Jobs\RunScanJob;
use App\Models\Asset;
use App\Models\Audit;
use App\Models\Finding;
use App\Models\Scan;
use App\Models\User;
use App\Notifications\ScanFinishedNotification;
use App\Services\FindingFactory;
use App\Services\ScanGuard;
use App\Services\Scanner\RealDriver;
use App\Services\Scanner\RuleEngine;
use App\Services\Scanner\SimulatedDriver;
use App\Services\SecurityScore;
use App\Services\SettingService;
use Illuminate\Support\Facades\Queue;

it('queues and runs an authorized simulated TCP scan', function (): void {
    config(['queue.default' => 'sync', 'netaegis.allow_public_scan' => false]);
    Queue::fake();
    $user = User::factory()->create(['role' => Role::Auditor]);
    $audit = Audit::create(['code' => 'AUD-2026-919', 'title' => 'Skan sinov auditi', 'standard' => 'custom', 'status' => 'in_progress', 'lead_id' => $user->id, 'start_date' => today(), 'end_date' => today()->addDays(10)]);
    $asset = Asset::create(['name' => 'Local Demo', 'type' => 'server', 'ip_address' => '10.20.1.15', 'criticality' => 3, 'environment' => 'development', 'status' => 'active', 'scan_authorized' => true, 'authorization_note' => 'Ichki test ruxsati']);
    $this->actingAs($user)->post('/scans', ['name' => 'Ichki test', 'type' => 'ports', 'driver' => 'simulated', 'audit_id' => $audit->id, 'asset_ids' => [$asset->id], 'ports_preset' => 'custom', 'ports' => [22], 'timeout' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('scans', ['name' => 'Ichki test', 'status' => 'queued', 'audit_id' => $audit->id]);
    Queue::assertPushed(RunScanJob::class);
    $scan = Scan::where('name', 'Ichki test')->firstOrFail();
    (new RunScanJob($scan->id))->handle(app(ScanGuard::class), app(SimulatedDriver::class), app(RealDriver::class), app(RuleEngine::class), app(FindingFactory::class), app(SettingService::class));
    $this->assertDatabaseHas('scans', ['id' => $scan->id, 'status' => 'completed', 'progress' => 100]);
    $this->assertDatabaseHas('scan_logs', ['scan_id' => $scan->id, 'level' => 'success']);
    $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id, 'type' => ScanFinishedNotification::class]);
});

it('reruns a finished scan with fresh authorization checks', function (): void {
    config(['queue.default' => 'sync', 'netaegis.allow_public_scan' => false]);
    Queue::fake();
    $user = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Rerun Host', 'type' => 'server', 'ip_address' => '10.20.1.25', 'criticality' => 3, 'environment' => 'development', 'status' => 'active', 'scan_authorized' => true, 'authorization_note' => 'Tasdiqlangan ichki sinov']);
    $original = Scan::create(['name' => 'Oldingi skan', 'type' => 'ports', 'driver' => 'simulated', 'status' => 'completed', 'options' => ['ports' => [22], 'timeout' => 1], 'total_targets' => 1, 'done_targets' => 1, 'started_by' => $user->id]);
    $original->targets()->create(['asset_id' => $asset->id, 'status' => 'done']);

    $this->actingAs($user)->post("/scans/{$original->id}/rerun")->assertRedirect();

    $rerun = Scan::where('name', 'Oldingi skan · qayta')->firstOrFail();
    expect($rerun->status)->toBe('queued')->and($rerun->options)->toBe(['ports' => [22], 'timeout' => 1]);
    $this->assertDatabaseHas('scan_targets', ['scan_id' => $rerun->id, 'asset_id' => $asset->id, 'status' => 'pending']);
    Queue::assertPushed(RunScanJob::class);
});

it('closes a remediated rule finding on rescan and restores the dashboard score', function (): void {
    config(['netaegis.simulation_delay' => false, 'netaegis.allow_public_scan' => false]);
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::unguarded(fn () => Asset::create(['id' => 3, 'name' => 'Router with Telnet', 'type' => 'router', 'ip_address' => '10.20.1.30', 'criticality' => 5, 'environment' => 'production', 'status' => 'active', 'scan_authorized' => true, 'authorization_note' => 'Ichki audit ruxsati']));
    $ports = [21, 22, 23, 25, 53, 80, 110, 143, 443, 445, 3306, 3389, 5432, 5900, 6379, 9200];
    $runScan = function (string $name) use ($asset, $auditor, $ports): Scan {
        $scan = Scan::create(['name' => $name, 'type' => 'full', 'driver' => 'simulated', 'status' => 'queued', 'options' => ['ports' => $ports, 'timeout' => 0.5], 'total_targets' => 1, 'started_by' => $auditor->id]);
        $scan->targets()->create(['asset_id' => $asset->id, 'status' => 'pending']);
        (new RunScanJob($scan->id))->handle(app(ScanGuard::class), app(SimulatedDriver::class), app(RealDriver::class), app(RuleEngine::class), app(FindingFactory::class), app(SettingService::class));

        return $scan->fresh();
    };
    $runScan('Telnet aniqlash');
    $finding = Finding::where('rule_id', 'NA-SVC-001')->firstOrFail();
    expect($finding->status)->toBe('new');
    $finding->update(['status' => 'retest']);
    $scoreBeforeRescan = app(SecurityScore::class)->calculate();

    $asset->update(['type' => 'web_app']);
    $secondScan = $runScan('Tuzatishni tekshirish');

    expect($secondScan->status)->toBe('completed')
        ->and($finding->fresh()->status)->toBe('closed')
        ->and($finding->fresh()->closed_at)->not->toBeNull()
        ->and(app(SecurityScore::class)->calculate())->toBeGreaterThan($scoreBeforeRescan);
});
