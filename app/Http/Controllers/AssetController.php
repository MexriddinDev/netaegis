<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\ScanTarget;
use App\Models\Segment;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AssetController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Asset::class);
        $search = $request->string('search')->value();
        $assets = Asset::query()->with(['segment:id,name,zone', 'owner:id,name'])->when($search !== '', fn ($q) => $q->where(fn ($inner) => $inner->where('name', 'like', "%$search%")->orWhere('ip_address', 'like', "%$search%")->orWhere('hostname', 'like', "%$search%")))->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->value()))->when($request->filled('zone'), fn ($q) => $q->whereHas('segment', fn ($segment) => $segment->where('zone', $request->string('zone')->value())))->when($request->filled('criticality'), fn ($q) => $q->where('criticality', $request->integer('criticality')))->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->value()))->when($request->has('authorized'), fn ($q) => $q->where('scan_authorized', $request->boolean('authorized')))->when($request->boolean('vulnerable'), fn ($q) => $q->whereHas('findings', fn ($finding) => $finding->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])->whereNull('finding_asset.resolved_at')))->orderBy('name')->paginate(20)->withQueryString();

        return Inertia::render('Assets/Index', [
            'assets' => $assets,
            'filters' => [...$request->only('search', 'type', 'zone', 'criticality', 'status', 'vulnerable'), 'authorized' => $request->has('authorized') ? $request->boolean('authorized') : null],
            'editAsset' => $request->user()->role->canManageAssessments() && $request->integer('edit') ? Asset::find($request->integer('edit')) : null,
            'segments' => Segment::orderBy('name')->get(['id', 'name', 'zone']),
            'owners' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canManage' => $request->user()->role->canManageAssessments(),
        ]);
    }

    public function show(Asset $asset): Response
    {
        $this->authorize('view', $asset);
        $asset->load(['segment', 'owner:id,name', 'services' => fn ($query) => $query->orderBy('port'), 'findings' => fn ($query) => $query->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])->wherePivotNull('resolved_at')->with('assignee:id,name')]);
        $scanHistory = ScanTarget::query()->with('scan:id,name,type,status,finished_at')->where('asset_id', $asset->id)->latest('id')->limit(20)->get();

        return Inertia::render('Assets/Show', [
            'asset' => $asset,
            'openFindingCounts' => $asset->findings->countBy('severity')->all(),
            'canEdit' => request()->user()->can('update', $asset),
            'canScan' => request()->user()->role->canManageAssessments() && $asset->scan_authorized,
            'scanHistory' => $scanHistory,
        ]);
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('create', Asset::class);
        $data = $request->validate($this->rules());
        if (! empty($data['scan_authorized']) && ! $request->boolean('authorization_confirmed')) {
            return back()->withErrors(['authorization_confirmed' => 'Aktivni tekshirish vakolatingizni tasdiqlang.']);
        }
        if (! empty($data['scan_authorized']) && blank($data['authorization_note'] ?? null)) {
            return back()->withErrors(['authorization_note' => 'Skanerlashga ruxsat asosini yozing.']);
        }
        $data['authorized_by'] = ! empty($data['scan_authorized']) ? $request->user()->id : null;
        $data['authorized_at'] = ! empty($data['scan_authorized']) ? now() : null;
        $asset = Asset::create($data);
        $activity->record($request, $request->user(), 'asset.created', $asset);

        return to_route('assets.index')->with('toast', ['type' => 'success', 'message' => 'Aktiv saqlandi.']);
    }

    public function update(Request $request, Asset $asset, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $asset);
        $data = $request->validate($this->rules($asset));
        if (! empty($data['scan_authorized']) && ! $request->boolean('authorization_confirmed')) {
            return back()->withErrors(['authorization_confirmed' => 'Aktivni tekshirish vakolatingizni tasdiqlang.']);
        }
        if (! empty($data['scan_authorized']) && blank($data['authorization_note'] ?? null)) {
            return back()->withErrors(['authorization_note' => 'Skanerlashga ruxsat asosini yozing.']);
        }
        $data['authorized_by'] = ! empty($data['scan_authorized']) ? $request->user()->id : null;
        $data['authorized_at'] = ! empty($data['scan_authorized']) ? ($asset->scan_authorized ? $asset->authorized_at : now()) : null;
        $asset->update($data);
        $activity->record($request, $request->user(), 'asset.updated', $asset, ['changed' => array_keys($asset->getChanges())]);

        return to_route('assets.index')->with('toast', ['type' => 'success', 'message' => 'Aktiv yangilandi.']);
    }

    public function destroy(Request $request, Asset $asset, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $asset);
        $asset->delete();
        $activity->record($request, $request->user(), 'asset.deleted', $asset);

        return to_route('assets.index')->with('toast', ['type' => 'success', 'message' => 'Aktiv o‘chirildi.']);
    }

    public function bulk(Request $request, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($request->user()->role->canManageAssessments(), 403);
        $data = $request->validate([
            'asset_ids' => ['required', 'array', 'min:1', 'max:256'], 'asset_ids.*' => ['integer', 'distinct', 'exists:assets,id'],
            'action' => ['required', Rule::in(['move_segment', 'authorize_scan', 'revoke_scan', 'delete'])],
            'segment_id' => ['required_if:action,move_segment', 'nullable', 'exists:segments,id'],
            'authorization_note' => ['required_if:action,authorize_scan', 'nullable', 'string', 'min:5', 'max:2000'],
            'authorization_confirmed' => ['exclude_unless:action,authorize_scan', 'accepted'],
        ]);
        DB::transaction(function () use ($data, $request): void {
            Asset::query()->whereIn('id', $data['asset_ids'])->get()->each(function (Asset $asset) use ($data, $request): void {
                match ($data['action']) {
                    'move_segment' => $asset->update(['segment_id' => $data['segment_id']]),
                    'authorize_scan' => $asset->update(['scan_authorized' => true, 'authorization_note' => $data['authorization_note'], 'authorized_by' => $request->user()->id, 'authorized_at' => now()]),
                    'revoke_scan' => $asset->update(['scan_authorized' => false, 'authorized_by' => null, 'authorized_at' => null]),
                    'delete' => $asset->delete(),
                };
            });
        });
        $activity->record($request, $request->user(), 'asset.bulk_updated', null, ['action' => $data['action'], 'asset_ids' => $data['asset_ids']]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Ommaviy amal bajarildi.']);
    }

    private function rules(?Asset $asset = null): array
    {
        return [
            'name' => ['required', 'string', 'max:160'], 'type' => ['required', Rule::in(['server', 'router', 'switch', 'firewall', 'access_point', 'workstation', 'printer', 'camera', 'iot', 'database', 'web_app', 'other'])],
            'ip_address' => ['nullable', 'ip', Rule::unique('assets', 'ip_address')->ignore($asset?->id)], 'mac_address' => ['nullable', 'string', 'max:32'],
            'hostname' => ['nullable', 'string', 'max:255'], 'os' => ['nullable', 'string', 'max:160'], 'vendor' => ['nullable', 'string', 'max:160'],
            'model' => ['nullable', 'string', 'max:160'], 'firmware_version' => ['nullable', 'string', 'max:160'], 'segment_id' => ['nullable', 'exists:segments,id'],
            'location' => ['nullable', 'string', 'max:160'], 'owner_id' => ['nullable', 'exists:users,id'], 'criticality' => ['required', 'integer', 'between:1,5'],
            'environment' => ['required', Rule::in(['production', 'staging', 'development'])], 'status' => ['required', Rule::in(['active', 'inactive', 'decommissioned'])],
            'tags' => ['nullable', 'array', 'max:40'], 'tags.*' => ['string', 'max:64'], 'scan_authorized' => ['sometimes', 'boolean'], 'authorization_note' => ['nullable', 'string', 'max:2000'], 'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
