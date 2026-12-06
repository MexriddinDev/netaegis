<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Asset;
use App\Models\Finding;

final class SecurityScore
{
    private const WEIGHTS = ['critical' => 10, 'high' => 6, 'medium' => 3, 'low' => 1, 'info' => 0];

    public function calculate(?iterable $assets = null, ?iterable $findings = null): int
    {
        $assets = collect($assets ?? Asset::active()->with('findings')->get());
        $findings = collect($findings ?? Finding::whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])->with('assets')->get());
        $penalty = 0.0;
        foreach ($findings as $finding) {
            if (! in_array($finding->status, ['new', 'confirmed', 'in_progress', 'retest'], true)) {
                continue;
            }
            $impact = collect($finding->assets ?? [])->filter(fn ($asset) => $asset->pivot?->resolved_at === null)
                ->max(fn ($asset) => 1 + (((int) $asset->criticality - 1) * .25)) ?? 0;
            $penalty += (self::WEIGHTS[$finding->severity] ?? 0) * $impact;
        }
        $score = (int) round(100 - ($penalty / max(5, $assets->where('status', 'active')->count())) * 8);

        return max(0, min(100, $score));
    }

    public function grade(int $score): string
    {
        return match (true) {
            $score >= 90 => 'A', $score >= 75 => 'B', $score >= 60 => 'C', $score >= 40 => 'D', default => 'F'
        };
    }
}
