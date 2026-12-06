<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Finding;
use App\Models\FindingTask;
use App\Models\User;
use App\Notifications\FindingAssignedNotification;
use App\Services\ActivityLogger;
use App\Services\CvssCalculator;
use App\Services\FindingFactory;
use App\Services\FindingWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class FindingController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Finding::class);
        $isEngineer = $request->user()->role->value === 'engineer';
        $mine = $request->has('mine') ? $request->boolean('mine') : $isEngineer;
        $findings = Finding::with(['assets:id,name,ip_address', 'assignee:id,name'])->when($request->string('severity')->isNotEmpty(), fn ($q) => $q->whereIn('severity', explode(',', $request->string('severity'))))->when($request->string('status')->isNotEmpty(), fn ($q) => $q->where('status', $request->string('status')))->when($mine, fn ($q) => $q->where('assignee_id', $request->user()->id))->when($request->boolean('overdue'), fn ($q) => $q->whereDate('due_date', '<', today())->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest']))->latest()->paginate(20)->withQueryString();

        return Inertia::render('Findings/Index', ['findings' => $findings, 'filters' => [...$request->only('severity', 'status', 'mine', 'overdue'), 'mine' => $mine], 'assets' => Asset::active()->orderBy('name')->get(['id', 'name']), 'engineers' => User::whereIn('role', ['engineer', 'auditor', 'admin'])->where('is_active', true)->orderBy('name')->get(['id', 'name']), 'canCreate' => $request->user()->role->canManageAssessments(), 'isEngineer' => $isEngineer]);
    }

    public function board(Request $request): Response
    {
        $this->authorize('viewAny', Finding::class);
        $mine = $request->has('mine') ? $request->boolean('mine') : $request->user()->role->value === 'engineer';
        $findings = Finding::query()
            ->with(['assets:id,name,ip_address', 'assignee:id,name'])
            ->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])
            ->when($mine, fn ($query) => $query->where('assignee_id', $request->user()->id))
            ->when($request->filled('severity'), fn ($query) => $query->where('severity', $request->string('severity')->value()))
            ->orderByDesc('severity')
            ->orderBy('due_date')
            ->get();

        return Inertia::render('Findings/Board', [
            'findings' => $findings,
            'filters' => ['mine' => $mine, 'severity' => $request->string('severity')->value()],
            'canManage' => $request->user()->role->canManageAssessments(),
            'isEngineer' => $request->user()->role->value === 'engineer',
            'currentUserId' => $request->user()->id,
        ]);
    }

    public function store(Request $request, FindingFactory $factory, CvssCalculator $cvss, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('create', Finding::class);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'description' => ['required', 'string', 'max:12000'], 'impact' => ['nullable', 'string', 'max:5000'],
            'recommendation' => ['required', 'string', 'max:5000'], 'remediation_plan' => ['nullable', 'string', 'max:5000'], 'severity' => ['required', Rule::in(['critical', 'high', 'medium', 'low', 'info'])],
            'cvss_vector' => ['nullable', 'string', 'regex:/^CVSS:3\\.1\\/AV:[NALP]\\/AC:[LH]\\/PR:[NLH]\\/UI:[NR]\\/S:[UC]\\/C:[NLH]\\/I:[NLH]\\/A:[NLH]$/'],
            'cve_ids' => ['nullable', 'string', 'max:500'], 'cwe' => ['nullable', 'string', 'max:32'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'], 'asset_id' => ['required', 'exists:assets,id'], 'assignee_id' => ['nullable', 'exists:users,id'],
        ]);
        $cveIds = array_values(array_filter(array_map('trim', explode(',', $data['cve_ids'] ?? ''))));
        Validator::make(['cve_ids' => $cveIds], ['cve_ids' => ['array', 'max:10'], 'cve_ids.*' => ['string', 'regex:/^CVE-\\d{4}-\\d{4,}$/i']])->validate();
        $data['cve_ids'] = $cveIds;
        if (! empty($data['assignee_id']) && ! User::whereKey($data['assignee_id'])->whereIn('role', ['engineer', 'auditor', 'admin'])->exists()) {
            return back()->withErrors(['assignee_id' => 'Ruxsat etilgan mutaxassisni tanlang.']);
        }
        if (! empty($data['cvss_vector'])) {
            $data['cvss_score'] = $cvss->calculate($data['cvss_vector']);
            $data['severity'] = $cvss->severity($data['cvss_score']);
        }
        $asset = Asset::findOrFail($data['asset_id']);
        $finding = $factory->record([...$data, 'source' => 'manual'], $asset, $request->user());
        $updates = array_intersect_key($data, array_flip(['assignee_id', 'remediation_plan', 'due_date', 'cwe']));
        if (blank($updates['due_date'] ?? null)) {
            unset($updates['due_date']);
        }
        $finding->update($updates);
        $activity->record($request, $request->user(), 'finding.created', $finding, ['source' => 'manual', 'severity' => $finding->severity]);
        if (! empty($updates['assignee_id'])) {
            User::find($updates['assignee_id'])?->notify(new FindingAssignedNotification($finding));
        }

        return to_route('findings.show', $finding)->with('toast', ['type' => 'success', 'message' => 'Zaiflik saqlandi.']);
    }

    public function show(Finding $finding): Response
    {
        $this->authorize('view', $finding);
        $finding->load(['assets:id,name,ip_address', 'assignee:id,name', 'reporter:id,name', 'comments.user:id,name', 'tasks', 'attachments']);
        $finding->load(['riskAcceptances.requester:id,name', 'riskAcceptances.approver:id,name']);
        $finding->attachments->each(fn ($attachment) => $attachment->setAttribute('download_url', URL::temporarySignedRoute('attachments.download', now()->addMinutes(10), ['attachment' => $attachment->id])));

        return Inertia::render('Findings/Show', ['finding' => $finding, 'users' => User::whereIn('role', ['admin', 'auditor', 'engineer'])->orderBy('name')->get(['id', 'name', 'role']), 'canApproveRisk' => request()->user()->role->value === 'admin', 'canRequestRisk' => request()->user()->can('comment', $finding), 'canUpload' => request()->user()->can('comment', $finding), 'canUpdate' => request()->user()->can('update', $finding)]);
    }

    public function transition(Request $request, Finding $finding, FindingWorkflow $workflow): RedirectResponse
    {
        $this->authorize('update', $finding);
        $data = $request->validate(['status' => ['required', 'string', 'max:32'], 'reason' => ['nullable', 'string', 'max:5000'], 'successful_rescan' => ['sometimes', 'boolean']]);
        $workflow->transition($finding, $data['status'], $request->user(), $data['reason'] ?? null, $request->boolean('successful_rescan'));

        return back()->with('toast', ['type' => 'success', 'message' => 'Zaiflik holati yangilandi.']);
    }

    public function comment(Request $request, Finding $finding, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('comment', $finding);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $finding->comments()->create(['user_id' => $request->user()->id, 'type' => 'comment', 'body' => $data['body']]);
        $activity->record($request, $request->user(), 'finding.commented', $finding);

        return back()->with('toast', ['type' => 'success', 'message' => 'Izoh qo‘shildi.']);
    }

    public function assign(Request $request, Finding $finding, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('create', Finding::class);
        $data = $request->validate(['assignee_id' => ['nullable', 'exists:users,id']]);
        if (! empty($data['assignee_id']) && ! User::whereKey($data['assignee_id'])->where('role', 'engineer')->exists()) {
            return back()->withErrors(['assignee_id' => 'Mas‘ul sifatida muhandisni tanlang.']);
        }
        $previousAssigneeId = $finding->assignee_id;
        $finding->update(['assignee_id' => $data['assignee_id'] ?? null]);
        if ($finding->assignee_id && $finding->assignee_id !== $previousAssigneeId) {
            User::find($finding->assignee_id)?->notify(new FindingAssignedNotification($finding));
        }
        $activity->record($request, $request->user(), 'finding.assigned', $finding, ['assignee_id' => $finding->assignee_id]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Mas‘ul yangilandi.']);
    }

    public function addTask(Request $request, Finding $finding): RedirectResponse
    {
        $this->authorize('update', $finding);
        $data = $request->validate(['title' => ['required', 'string', 'max:180']]);
        $position = (int) $finding->tasks()->max('position') + 1;
        $finding->tasks()->create([...$data, 'position' => $position]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Tuzatish vazifasi qo‘shildi.']);
    }

    public function toggleTask(Request $request, FindingTask $task): RedirectResponse
    {
        $this->authorize('update', $task->finding);
        $task->update(['is_done' => ! $task->is_done]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Vazifa holati yangilandi.']);
    }
}
