<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Audit;
use App\Models\Finding;
use App\Services\SecurityScore;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(SecurityScore $securityScore): Response
    {
        $openStatuses = ['new', 'confirmed', 'in_progress', 'retest'];
        $activeAssets = Asset::active()->count();
        $openFindings = Finding::whereIn('status', $openStatuses)->count();
        $score = $securityScore->calculate();
        $created = Finding::selectRaw('DATE(created_at) as day, COUNT(*) as total')->where('created_at', '>=', now()->subDays(29)->startOfDay())->groupBy('day')->pluck('total', 'day');
        $closed = Finding::selectRaw('DATE(closed_at) as day, COUNT(*) as total')->whereNotNull('closed_at')->where('closed_at', '>=', now()->subDays(29)->startOfDay())->groupBy('day')->pluck('total', 'day');
        $dailyOpen = max(0, $openFindings - (int) $created->sum() + (int) $closed->sum());
        $trend = [];
        for ($offset = 29; $offset >= 0; $offset--) {
            $day = now()->subDays($offset)->toDateString();
            $dailyOpen += (int) ($created[$day] ?? 0) - (int) ($closed[$day] ?? 0);
            $trend[] = ['day' => $day, 'open' => max(0, $dailyOpen), 'created' => (int) ($created[$day] ?? 0), 'closed' => (int) ($closed[$day] ?? 0)];
        }
        $severity = Finding::whereIn('status', $openStatuses)->selectRaw('severity, COUNT(*) as total')->groupBy('severity')->pluck('total', 'severity');
        $riskyAssets = Asset::active()->withCount(['findings' => fn ($query) => $query->whereIn('findings.status', $openStatuses)->whereNull('finding_asset.resolved_at')])->orderByDesc('findings_count')->limit(5)->get(['id', 'name', 'ip_address', 'criticality']);
        $audits = Audit::whereIn('status', ['in_progress', 'planned'])->withCount(['controls as checked_controls' => fn ($query) => $query->where('audit_controls.status', '!=', 'not_checked')])->withCount('controls')->orderBy('start_date')->limit(4)->get(['id', 'title', 'status', 'start_date', 'end_date']);

        return Inertia::render('Dashboard', [
            'metrics' => ['score' => $score, 'grade' => $securityScore->grade($score), 'activeAssets' => $activeAssets, 'openFindings' => $openFindings,
                'criticalHigh' => Finding::whereIn('status', $openStatuses)->whereIn('severity', ['critical', 'high'])->count(),
                'overdue' => Finding::whereIn('status', $openStatuses)->whereDate('due_date', '<', today())->count(),
                'scannedAssets' => Asset::active()->whereNotNull('last_scanned_at')->count(), 'totalAssets' => $activeAssets],
            'trend' => $trend, 'severity' => collect(['critical', 'high', 'medium', 'low', 'info'])->map(fn ($key) => ['severity' => $key, 'total' => (int) ($severity[$key] ?? 0)]),
            'riskyAssets' => $riskyAssets, 'audits' => $audits,
        ]);
    }
}
