<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\AssetService;
use App\Models\Finding;
use App\Models\Scan;
use App\Models\User;
use App\Notifications\ScanFinishedNotification;
use App\Services\FindingFactory;
use App\Services\ScanGuard;
use App\Services\Scanner\RealDriver;
use App\Services\Scanner\RuleEngine;
use App\Services\Scanner\ScanOptions;
use App\Services\Scanner\SimulatedDriver;
use App\Services\SettingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class RunScanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $scanId) {}

    public function handle(ScanGuard $guard, SimulatedDriver $simulated, RealDriver $real, RuleEngine $rules, FindingFactory $findingFactory, SettingService $settings): void
    {
        $scan = Scan::with('targets.asset')->findOrFail($this->scanId);
        if ($scan->status === 'cancelled') {
            return;
        }
        $scan->update(['status' => 'running', 'started_at' => now()]);
        $this->log($scan, 'info', 'Skanlash boshlandi.');
        $options = new ScanOptions($scan->options['ports'] ?? [22, 23, 21, 80, 443, 445, 3306, 3389, 5432, 5900, 6379, 9200], (float) ($scan->options['timeout'] ?? 1.5), (int) $settings->get('scan_concurrency', config('netaegis.scan_max_concurrency', 20)));
        $counters = ['hosts_up' => 0, 'open_ports' => 0, 'findings_new' => 0, 'findings_resolved' => 0];
        foreach ($scan->targets as $index => $target) {
            $scan->refresh();
            if ($scan->status === 'cancelled') {
                break;
            }
            if ($target->status === 'skipped') {
                continue;
            }
            $asset = $target->asset;
            try {
                $guard->authorize($asset);
            } catch (\Throwable $exception) {
                $target->update(['status' => 'skipped', 'skip_reason' => $exception->getMessage(), 'finished_at' => now()]);
                $this->log($scan, 'warn', "{$asset->name}: skanlash o‘tkazib yuborildi.");
                $this->progress($scan, $index + 1);

                continue;
            }
            $target->update(['status' => 'running', 'started_at' => now()]);
            $driver = $scan->driver === 'real' ? $real : $simulated;
            try {
                $result = $driver->scanTarget($asset, $options, fn (string $level, string $message) => $this->log($scan, $level, $message));
                foreach ($result->services as $service) {
                    AssetService::updateOrCreate(['asset_id' => $asset->id, 'port' => $service['port'], 'protocol' => $service['protocol']], [...$service, 'first_seen_at' => now(), 'last_seen_at' => now(), 'scan_id' => $scan->id]);
                }
                $asset->loadMissing('segment');
                $evaluated = $rules->evaluate($asset, $result->services, $result->metadata);
                $detected = [];
                $reporter = User::findOrFail($scan->started_by);
                foreach ($evaluated as $findingData) {
                    $detected[] = $findingData['rule_id'];
                    $existing = Finding::where('fingerprint', sha1($findingData['rule_id'].'|'.($scan->audit_id ?? 0)))->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])->exists();
                    $findingFactory->record([
                        'rule_id' => $findingData['rule_id'], 'title' => $findingData['title'], 'description' => $findingData['title'],
                        'recommendation' => $findingData['recommendation'], 'severity' => $findingData['severity'], 'source' => 'scan',
                        'audit_id' => $scan->audit_id, 'scan_id' => $scan->id,
                    ], $asset, $reporter, $findingData['port'], $findingData['evidence']);
                    if (! $existing) {
                        $counters['findings_new']++;
                    }
                }
                if (count($options->ports) >= 16) {
                    $openFindings = $asset->findings()->where('source', 'scan')->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])->wherePivotNull('resolved_at')->get();
                    foreach ($openFindings as $openFinding) {
                        if ($openFinding->rule_id && ! in_array($openFinding->rule_id, $detected, true)) {
                            $findingFactory->resolveMissing($openFinding, $asset);
                            $counters['findings_resolved']++;
                        }
                    }
                }
                $asset->update(['last_scanned_at' => now()]);
                $target->update(['status' => 'done', 'finished_at' => now(), 'result' => ['reachable' => $result->reachable, 'services' => $result->services, 'metadata' => $result->metadata]]);
                $counters['hosts_up'] += $result->reachable ? 1 : 0;
                $counters['open_ports'] += count($result->services);
            } catch (\Throwable $exception) {
                $target->update(['status' => 'failed', 'finished_at' => now(), 'skip_reason' => 'Tekshiruv bajarilmadi.']);
                $this->log($scan, 'error', "{$asset->name}: tekshiruv bajarilmadi.");
            }
            $this->progress($scan, $index + 1);
        }
        $scan->refresh();
        if ($scan->status !== 'cancelled') {
            $scan->update(['status' => 'completed', 'progress' => 100, 'finished_at' => now(), 'summary' => $counters]);
        } else {
            $scan->update(['finished_at' => now(), 'summary' => $counters]);
        }
        $this->log($scan, $scan->status === 'cancelled' ? 'warn' : 'success', $scan->status === 'cancelled' ? 'Skan foydalanuvchi tomonidan bekor qilindi.' : 'Skan yakunlandi.');
        if ($scan->status === 'completed' && $scan->started_by) {
            User::find($scan->started_by)?->notify(new ScanFinishedNotification($scan));
        }
    }

    private function progress(Scan $scan, int $done): void
    {
        $total = max(1, $scan->total_targets);
        $scan->update(['done_targets' => $done, 'progress' => min(99, (int) floor($done / $total * 100))]);
    }

    private function log(Scan $scan, string $level, string $message): void
    {
        $scan->logs()->create(['level' => $level, 'message' => $message, 'created_at' => now()]);
    }
}
