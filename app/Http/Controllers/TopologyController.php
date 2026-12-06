<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class TopologyController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Asset::class);
        $assets = Asset::query()->with('segment:id,name,zone,cidr')->orderBy('name')->get();
        $severities = DB::table('finding_asset')
            ->join('findings', 'findings.id', '=', 'finding_asset.finding_id')
            ->whereNull('findings.deleted_at')->whereNull('finding_asset.resolved_at')
            ->whereIn('findings.status', ['new', 'confirmed', 'in_progress', 'retest'])
            ->select('finding_asset.asset_id', 'findings.severity', DB::raw('count(*) as total'))
            ->groupBy('finding_asset.asset_id', 'findings.severity')->get()
            ->groupBy('asset_id')->map(fn ($rows): array => $rows->pluck('total', 'severity')->all());

        return Inertia::render('Assets/Topology', [
            'assets' => $assets->map(fn (Asset $asset): array => [
                'id' => $asset->id, 'name' => $asset->name, 'type' => $asset->type, 'ip_address' => $asset->ip_address,
                'os' => $asset->os, 'scan_authorized' => $asset->scan_authorized, 'map_x' => $asset->map_x,
                'map_y' => $asset->map_y, 'segment' => $asset->segment,
                'open_findings_count' => array_sum($severities->get($asset->id, [])),
                'severity_counts' => $severities->get($asset->id, []),
            ]),
            'canSave' => request()->user()->role->canManageAssessments(),
            'canScan' => request()->user()->role->canManageAssessments(),
        ]);
    }

    public function savePositions(Request $request, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($request->user()->role->canManageAssessments(), 403);
        $data = $request->validate(['positions' => ['required', 'array', 'max:256'], 'positions.*.id' => ['required', 'integer', 'exists:assets,id'], 'positions.*.x' => ['required', 'numeric', 'between:-10000,10000'], 'positions.*.y' => ['required', 'numeric', 'between:-10000,10000']]);
        DB::transaction(function () use ($data): void {
            foreach ($data['positions'] as $position) {
                Asset::whereKey($position['id'])->update(['map_x' => $position['x'], 'map_y' => $position['y']]);
            }
        });
        $activity->record($request, $request->user(), 'asset.topology_updated', null, ['asset_count' => count($data['positions'])]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Xaritadagi joylashuv saqlandi.']);
    }
}
