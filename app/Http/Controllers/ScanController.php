<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Jobs\RunScanJob;
use App\Models\Asset;
use App\Models\Audit;
use App\Models\Scan;
use App\Services\ScanGuard;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ScanController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Scan::class);

        return Inertia::render('Scans/Index', ['scans' => Scan::with('starter:id,name')->latest()->paginate(15)]);
    }

    public function create(Request $request, SettingService $settings): Response
    {
        $this->authorize('create', Scan::class);
        $selectedAuditId = $request->integer('audit_id') ?: null;
        $selectedAssetIds = $selectedAuditId ? Audit::findOrFail($selectedAuditId)->assets()->where('assets.status', 'active')->pluck('assets.id')->all() : [];

        return Inertia::render('Scans/Create', ['assets' => Asset::active()->orderBy('name')->get(['id', 'name', 'type', 'ip_address', 'scan_authorized', 'criticality']), 'audits' => Audit::whereIn('status', ['planned', 'in_progress'])->orderByDesc('id')->get(['id', 'code', 'title']), 'selectedAssetId' => $request->integer('asset_id') ?: null, 'selectedAssetIds' => $selectedAssetIds, 'selectedAuditId' => $selectedAuditId, 'defaultDriver' => $settings->get('scan_mode', config('netaegis.scan_driver', 'simulated')), 'defaultTimeout' => (float) $settings->get('scan_timeout', config('netaegis.scan_connect_timeout', 1.5))]);
    }

    public function store(Request $request, ScanGuard $guard): RedirectResponse
    {
        $this->authorize('create', Scan::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'type' => ['required', Rule::in(['discovery', 'ports', 'full', 'web_tls'])],
            'driver' => ['required', Rule::in(['simulated', 'real'])], 'asset_ids' => ['required', 'array', 'min:1', 'max:256'],
            'audit_id' => ['nullable', 'integer', Rule::exists('audits', 'id')->whereIn('status', ['planned', 'in_progress'])],
            'ports_preset' => ['required', Rule::in(['top100', 'top1000', 'custom'])],
            'asset_ids.*' => ['required', 'integer', 'distinct', 'exists:assets,id'], 'ports' => ['nullable', 'array', 'max:1024'], 'ports.*' => ['integer', 'between:1,65535'],
            'timeout' => ['nullable', 'numeric', 'between:0.5,5'],
        ]);
        if ($data['driver'] === 'real' && ! config('netaegis.allow_real_scan', true)) {
            abort(403);
        }
        if ($data['ports_preset'] !== 'custom') {
            $data['ports'] = config('netaegis.port_presets.'.$data['ports_preset']);
        } elseif (empty($data['ports'])) {
            return back()->withErrors(['ports' => 'Maxsus portlar ro‘yxatini kiriting.']);
        }
        $assets = Asset::whereIn('id', $data['asset_ids'])->get()->keyBy('id');
        $scan = DB::transaction(function () use ($data, $assets, $request, $guard): Scan {
            $scan = Scan::create(['audit_id' => $data['audit_id'] ?? null, 'name' => $data['name'], 'type' => $data['type'], 'driver' => $data['driver'], 'status' => 'queued', 'options' => ['ports' => $data['ports'] ?? [22, 23, 21, 80, 443, 445, 3306, 3389, 5432, 5900, 6379, 9200], 'timeout' => $data['timeout'] ?? 1.5], 'total_targets' => count($data['asset_ids']), 'started_by' => $request->user()->id]);
            foreach ($data['asset_ids'] as $assetId) {
                $asset = $assets->get($assetId);
                try {
                    $guard->authorize($asset);
                    $scan->targets()->create(['asset_id' => $asset->id, 'status' => 'pending']);
                } catch (\Throwable $exception) {
                    $scan->targets()->create(['asset_id' => $asset->id, 'status' => 'skipped', 'skip_reason' => $exception->getMessage(), 'finished_at' => now()]);
                    $scan->logs()->create(['level' => 'warn', 'message' => "{$asset->name}: skanlash o‘tkazib yuborildi.", 'created_at' => now()]);
                }
            }
            DB::table('activity_logs')->insert(['user_id' => $request->user()->id, 'action' => 'scan.started', 'subject_type' => Scan::class, 'subject_id' => $scan->id, 'properties' => json_encode(['asset_ids' => $data['asset_ids']]), 'ip' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]);

            return $scan;
        });
        RunScanJob::dispatch($scan->id)->afterCommit();

        return to_route('scans.show', $scan)->with('toast', ['type' => 'success', 'message' => 'Skan navbatga qo‘shildi.']);
    }

    public function show(Request $request, Scan $scan): Response
    {
        $this->authorize('view', $scan);

        return Inertia::render('Scans/Show', ['scan' => $scan->load(['targets.asset:id,name,ip_address', 'logs' => fn ($query) => $query->orderBy('id')->limit(100)]), 'canManage' => $request->user()->can('create', Scan::class)]);
    }

    public function progress(Request $request, Scan $scan): JsonResponse
    {
        $this->authorize('view', $scan);
        $after = max(0, (int) $request->query('after', 0));

        return response()->json([
            'status' => $scan->status, 'progress' => $scan->progress, 'done_targets' => $scan->done_targets, 'total_targets' => $scan->total_targets,
            'counters' => $scan->summary ?? ['hosts_up' => 0, 'open_ports' => 0, 'findings_new' => 0, 'findings_resolved' => 0],
            'logs' => $scan->logs()->where('id', '>', $after)->orderBy('id')->limit(100)->get(['id', 'level', 'message', 'created_at']),
            'current_target' => $scan->targets()->where('status', 'running')->with('asset:id,name')->first()?->asset?->name,
        ]);
    }

    public function cancel(Scan $scan): RedirectResponse
    {
        $this->authorize('cancel', $scan);
        $scan->update(['status' => 'cancelled']);

        return back()->with('toast', ['type' => 'success', 'message' => 'Skan bekor qilindi.']);
    }

    public function rerun(Request $request, Scan $scan, ScanGuard $guard): RedirectResponse
    {
        $this->authorize('create', Scan::class);
        abort_unless(in_array($scan->status, ['completed', 'failed', 'cancelled'], true), 422, 'Faqat yakunlangan skanni qayta ishga tushirish mumkin.');
        $targets = $scan->targets()->with('asset')->get();
        $next = DB::transaction(function () use ($request, $scan, $targets, $guard): Scan {
            $rerun = Scan::create(['audit_id' => $scan->audit_id, 'name' => $scan->name.' · qayta', 'type' => $scan->type, 'driver' => $scan->driver, 'status' => 'queued', 'options' => $scan->options, 'total_targets' => $targets->count(), 'started_by' => $request->user()->id]);
            foreach ($targets as $target) {
                try {
                    $guard->authorize($target->asset);
                    $rerun->targets()->create(['asset_id' => $target->asset_id, 'status' => 'pending']);
                } catch (\Throwable $exception) {
                    $rerun->targets()->create(['asset_id' => $target->asset_id, 'status' => 'skipped', 'skip_reason' => $exception->getMessage(), 'finished_at' => now()]);
                }
            }
            DB::table('activity_logs')->insert(['user_id' => $request->user()->id, 'action' => 'scan.rerun', 'subject_type' => Scan::class, 'subject_id' => $rerun->id, 'properties' => json_encode(['source_scan_id' => $scan->id]), 'ip' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]);

            return $rerun;
        });
        RunScanJob::dispatch($next->id)->afterCommit();

        return to_route('scans.show', $next)->with('toast', ['type' => 'success', 'message' => 'Skan qayta navbatga qo‘shildi.']);
    }
}
