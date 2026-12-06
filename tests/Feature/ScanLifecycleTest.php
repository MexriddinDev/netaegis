<?php

use App\Enums\Role;
use App\Jobs\RunScanJob;
use App\Models\Asset;
use App\Models\Scan;
use App\Models\User;
use App\Services\FindingFactory;
use App\Services\ScanGuard;
use App\Services\Scanner\RealDriver;
use App\Services\Scanner\RuleEngine;
use App\Services\Scanner\SimulatedDriver;
use Illuminate\Support\Facades\Queue;

it('queues and runs an authorized simulated TCP scan', function (): void {
    config(['queue.default' => 'sync', 'netaegis.allow_public_scan' => false]);
    Queue::fake();
    $user = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Local Demo', 'type' => 'server', 'ip_address' => '10.20.1.15', 'criticality' => 3, 'environment' => 'development', 'status' => 'active', 'scan_authorized' => true, 'authorization_note' => 'Ichki test ruxsati']);
    $this->actingAs($user)->post('/scans', ['name' => 'Ichki test', 'type' => 'ports', 'driver' => 'simulated', 'asset_ids' => [$asset->id], 'ports_preset' => 'custom', 'ports' => [22], 'timeout' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('scans', ['name' => 'Ichki test', 'status' => 'queued']);
    Queue::assertPushed(RunScanJob::class);
    $scan = Scan::where('name', 'Ichki test')->firstOrFail();
    (new RunScanJob($scan->id))->handle(app(ScanGuard::class), app(SimulatedDriver::class), app(RealDriver::class), app(RuleEngine::class), app(FindingFactory::class));
    $this->assertDatabaseHas('scans', ['id' => $scan->id, 'status' => 'completed', 'progress' => 100]);
    $this->assertDatabaseHas('scan_logs', ['scan_id' => $scan->id, 'level' => 'success']);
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
