<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Audit;
use App\Models\AuditControl;
use App\Models\Control;
use App\Models\Finding;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SecurityScore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AuditController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Audit::class);
        $audits = Audit::with(['lead:id,name'])->withCount(['assets', 'controls'])->latest()->paginate(12);

        return Inertia::render('Audits/Index', [
            'audits' => $audits,
            'assets' => Asset::active()->orderBy('name')->get(['id', 'name', 'ip_address']),
            'leads' => User::query()->whereIn('role', ['admin', 'auditor'])->orderBy('name')->get(['id', 'name']),
            'members' => User::query()->where('is_active', true)->whereIn('role', ['admin', 'auditor', 'engineer'])->orderBy('name')->get(['id', 'name', 'role']),
            'controls' => Control::query()->where('is_active', true)->orderBy('category')->orderBy('code')->get(['id', 'code', 'category', 'title', 'severity_if_failed']),
        ]);
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('create', Audit::class);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string', 'max:5000'], 'scope_description' => ['nullable', 'string', 'max:5000'],
            'standard' => ['required', Rule::in(['cis', 'iso27001', 'nist_csf', 'custom'])], 'lead_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['admin', 'auditor'])->where('is_active', true))],
            'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'asset_ids' => ['required', 'array', 'min:1', 'max:256'], 'asset_ids.*' => ['integer', 'distinct', 'exists:assets,id'],
            'control_ids' => ['nullable', 'array', 'max:46'], 'control_ids.*' => ['integer', 'distinct', 'exists:controls,id'], 'member_ids' => ['nullable', 'array', 'max:100'], 'member_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['admin', 'auditor', 'engineer'])->where('is_active', true))],
        ]);
        $audit = DB::transaction(function () use ($data): Audit {
            $year = now()->year;
            $lastCode = Audit::withTrashed()->where('code', 'like', "AUD-$year-%")->lockForUpdate()->orderByDesc('id')->value('code');
            $sequence = $lastCode && preg_match('/-(\d+)$/', $lastCode, $matches) ? ((int) $matches[1]) + 1 : 1;
            $auditData = $data;
            unset($auditData['asset_ids']);
            $controlIds = $auditData['control_ids'] ?? Control::where('is_active', true)->pluck('id')->all();
            $memberIds = $auditData['member_ids'] ?? [];
            unset($auditData['control_ids'], $auditData['member_ids']);
            $audit = Audit::create([...$auditData, 'code' => sprintf('AUD-%d-%03d', $year, $sequence), 'status' => 'planned']);
            $audit->assets()->sync($data['asset_ids']);
            $audit->controls()->sync($controlIds);
            $audit->users()->sync($memberIds);

            return $audit;
        });
        $activity->record($request, $request->user(), 'audit.created', $audit);

        return to_route('audits.show', $audit)->with('toast', ['type' => 'success', 'message' => 'Audit yaratildi.']);
    }

    public function show(Audit $audit): Response
    {
        $this->authorize('view', $audit);
        $audit->load(['lead:id,name', 'assets:id,name,ip_address', 'controls' => fn ($query) => $query->orderBy('code')]);

        $controlEvidence = AuditControl::query()->where('audit_id', $audit->id)->with('attachments.uploadedBy:id,name')->get()->mapWithKeys(fn (AuditControl $control): array => [$control->id => $control->attachments->map(fn ($attachment): array => ['id' => $attachment->id, 'name' => $attachment->original_name, 'size' => $attachment->size, 'uploaded_by' => $attachment->uploadedBy?->name, 'download_url' => URL::temporarySignedRoute('attachments.download', now()->addMinutes(10), ['attachment' => $attachment->id])])->all()]);

        return Inertia::render('Audits/Show', ['audit' => $audit, 'controlEvidence' => $controlEvidence, 'canUpdate' => request()->user()->role->canManageAssessments()]);
    }

    public function transition(Request $request, Audit $audit, SecurityScore $score, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $audit);
        $data = $request->validate(['status' => ['required', Rule::in(['in_progress', 'reporting', 'completed', 'archived'])]]);
        $next = ['planned' => 'in_progress', 'in_progress' => 'reporting', 'reporting' => 'completed', 'completed' => 'archived'][$audit->status->value] ?? null;
        if ($next !== $data['status']) {
            return back()->withErrors(['status' => 'Audit holatini bu ketma-ketlikda o‘zgartirib bo‘lmaydi.']);
        }
        $updates = ['status' => $next];
        if ($next === 'completed') {
            if ($audit->controls()->wherePivot('status', 'not_checked')->exists()) {
                return back()->withErrors(['status' => 'Auditni yakunlashdan oldin barcha nazoratlarni tekshiring.']);
            }
            $assets = $audit->assets()->where('assets.status', 'active')->with('findings')->get();
            $assetIds = $assets->pluck('id');
            $findings = Finding::whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])->where(fn ($query) => $query->where('audit_id', $audit->id)->orWhereHas('assets', fn ($assetsQuery) => $assetsQuery->whereIn('assets.id', $assetIds)))->with('assets')->get();
            $updates['final_score'] = $score->calculate($assets, $findings);
            $updates['completed_at'] = now();
        }
        $audit->update($updates);
        $activity->record($request, $request->user(), 'audit.status_changed', $audit, ['status' => $next]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Audit holati yangilandi.']);
    }
}
