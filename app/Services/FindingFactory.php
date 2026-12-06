<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Asset;
use App\Models\Finding;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class FindingFactory
{
    public function __construct(private readonly SlaService $sla) {}

    public function record(array $data, Asset $asset, User $reporter, ?int $port = null, ?string $evidence = null): Finding
    {
        $fingerprint = isset($data['rule_id']) ? sha1($data['rule_id'].'|'.($data['audit_id'] ?? 0)) : null;

        return DB::transaction(function () use ($data, $asset, $reporter, $port, $evidence, $fingerprint): Finding {
            $open = $fingerprint ? Finding::where('fingerprint', $fingerprint)->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])->lockForUpdate()->first() : null;
            if ($open) {
                $open->assets()->syncWithoutDetaching([$asset->id => ['port' => $port, 'evidence' => $evidence, 'detected_at' => now(), 'resolved_at' => null]]);

                return $open->refresh();
            }
            $closed = $fingerprint ? Finding::where('fingerprint', $fingerprint)->whereIn('status', ['closed', 'false_positive'])->latest('id')->lockForUpdate()->first() : null;
            if ($closed) {
                $closed->forceFill(['status' => 'confirmed', 'closed_at' => null, 'confirmed_at' => now(), 'reopened_count' => $closed->reopened_count + 1])->save();
                $closed->assets()->syncWithoutDetaching([$asset->id => ['port' => $port, 'evidence' => $evidence, 'detected_at' => now(), 'resolved_at' => null]]);
                $closed->comments()->create(['user_id' => null, 'type' => 'system', 'body' => 'Qayta aniqlandi.', 'meta' => ['source' => $data['source'] ?? 'scan']]);

                return $closed->refresh();
            }
            $year = now()->year;
            $lastCode = Finding::withTrashed()->where('code', 'like', "VULN-$year-%")->lockForUpdate()->orderByDesc('id')->value('code');
            $sequence = $lastCode && preg_match('/-(\d+)$/', $lastCode, $matches) ? (int) $matches[1] + 1 : 1;
            $finding = Finding::create([
                'code' => sprintf('VULN-%d-%04d', $year, $sequence), 'title' => $data['title'], 'description' => $data['description'] ?? $data['title'],
                'impact' => $data['impact'] ?? null, 'recommendation' => $data['recommendation'] ?? 'Zaiflikni bartaraf eting.', 'severity' => $data['severity'],
                'cvss_vector' => $data['cvss_vector'] ?? null, 'cvss_score' => $data['cvss_score'] ?? null, 'cve_ids' => $data['cve_ids'] ?? [], 'cwe' => $data['cwe'] ?? null,
                'status' => 'new', 'source' => $data['source'] ?? 'scan', 'rule_id' => $data['rule_id'] ?? null, 'fingerprint' => $fingerprint,
                'audit_id' => $data['audit_id'] ?? null, 'scan_id' => $data['scan_id'] ?? null, 'reporter_id' => $reporter->id,
                'due_date' => $this->sla->dueDate($data['severity'], now()),
            ]);
            $finding->assets()->attach($asset->id, ['port' => $port, 'evidence' => $evidence, 'detected_at' => now()]);

            return $finding;
        });
    }

    public function resolveMissing(Finding $finding, Asset $asset): void
    {
        $finding->assets()->updateExistingPivot($asset->id, ['resolved_at' => now()]);
        $allResolved = ! $finding->assets()->wherePivotNull('resolved_at')->exists();
        if ($allResolved && in_array($finding->status, ['retest', 'in_progress'], true)) {
            $finding->update(['status' => 'closed', 'closed_at' => now()]);
            $finding->comments()->create(['user_id' => null, 'type' => 'system', 'body' => 'Qayta skan natijasi bo‘yicha avtomatik yopildi.', 'meta' => ['from' => $finding->status, 'to' => 'closed']]);
        }
    }
}
