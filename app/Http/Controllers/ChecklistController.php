<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditControl;
use App\Models\Finding;
use App\Services\ActivityLogger;
use App\Services\SlaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ChecklistController extends Controller
{
    public function update(Request $request, AuditControl $auditControl, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $auditControl->audit);
        $data = $request->validate([
            'status' => ['required', Rule::in(['not_checked', 'compliant', 'partial', 'non_compliant', 'not_applicable'])],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);
        if ($data['status'] === 'non_compliant' && blank($data['note'] ?? null)) {
            return back()->withErrors(['note' => 'Nomuvofiq nazorat uchun dalil yoki izoh yozing.']);
        }
        $auditControl->update([...$data, 'checked_by' => $request->user()->id, 'checked_at' => now()]);
        $activity->record($request, $request->user(), 'audit.control_updated', $auditControl, ['status' => $data['status']]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Nazorat holati saqlandi.']);
    }

    public function createFinding(Request $request, AuditControl $auditControl, SlaService $sla, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $auditControl->audit);
        abort_unless(in_array($auditControl->status, ['partial', 'non_compliant'], true), 422, 'Faqat qisman yoki nomuvofiq nazoratdan zaiflik yaratish mumkin.');
        abort_if($auditControl->finding_id, 422, 'Bu nazoratga zaiflik allaqachon biriktirilgan.');
        $data = $request->validate(['asset_ids' => ['nullable', 'array', 'max:256'], 'asset_ids.*' => ['integer', 'distinct', 'exists:assets,id']]);
        $assetIds = $data['asset_ids'] ?? [];
        $allowedIds = $auditControl->audit->assets()->whereIn('assets.id', $assetIds)->pluck('assets.id')->all();
        if (count($allowedIds) !== count($assetIds)) {
            return back()->withErrors(['asset_ids' => 'Faqat audit qamrovidagi aktivlarni tanlang.']);
        }
        $control = $auditControl->control;
        $severity = $control->severity_if_failed;
        if ($auditControl->status === 'partial') {
            $severity = match ($severity) {
                'critical' => 'high', 'high' => 'medium', 'medium' => 'low', 'low' => 'info', default => 'info'
            };
        }
        $finding = DB::transaction(function () use ($request, $auditControl, $control, $severity, $assetIds, $sla): Finding {
            $lastCode = Finding::withTrashed()->where('code', 'like', 'VULN-'.now()->year.'-%')->lockForUpdate()->orderByDesc('id')->value('code');
            $sequence = $lastCode && preg_match('/-(\d+)$/', $lastCode, $matches) ? (int) $matches[1] + 1 : 1;
            $finding = Finding::create([
                'code' => sprintf('VULN-%d-%04d', now()->year, $sequence), 'title' => 'Nomuvofiqlik: '.$control->title,
                'description' => $auditControl->note ?: $control->description, 'recommendation' => $control->guidance,
                'severity' => $severity, 'status' => 'new', 'source' => 'checklist', 'rule_id' => 'CHECKLIST-'.$control->code,
                'audit_id' => $auditControl->audit_id, 'audit_control_id' => $auditControl->id,
                'reporter_id' => $request->user()->id, 'due_date' => $sla->dueDate($severity, now()),
            ]);
            if ($assetIds !== []) {
                $finding->assets()->attach($assetIds, ['detected_at' => now()]);
            }
            $auditControl->update(['finding_id' => $finding->id]);

            return $finding;
        });
        $activity->record($request, $request->user(), 'finding.created', $finding, ['source' => 'checklist', 'severity' => $finding->severity]);

        return to_route('findings.show', $finding)->with('toast', ['type' => 'success', 'message' => 'Checklist asosida zaiflik yaratildi.']);
    }
}
