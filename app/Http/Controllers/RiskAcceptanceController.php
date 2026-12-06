<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Finding;
use App\Models\RiskAcceptance;
use App\Services\ActivityLogger;
use App\Services\FindingWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class RiskAcceptanceController extends Controller
{
    public function store(Request $request, Finding $finding, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('comment', $finding);
        abort_unless(in_array($finding->status, ['confirmed', 'in_progress'], true), 422, 'Bu holatdagi zaiflik uchun xavf so‘rovi yuborib bo‘lmaydi.');
        abort_if($finding->riskAcceptances()->where('status', 'pending')->exists(), 422, 'Ko‘rib chiqilayotgan so‘rov mavjud.');
        $data = $request->validate(['justification' => ['required', 'string', 'min:10', 'max:5000'], 'expires_at' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(180)->toDateString()]]);
        $riskAcceptance = $finding->riskAcceptances()->create([...$data, 'requested_by' => $request->user()->id, 'status' => 'pending']);
        $activity->record($request, $request->user(), 'risk.requested', $riskAcceptance, ['finding_id' => $finding->id, 'expires_at' => $data['expires_at']]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Xavfni qabul qilish so‘rovi yuborildi.']);
    }

    public function decide(Request $request, RiskAcceptance $riskAcceptance, FindingWorkflow $workflow, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($request->user()->role->value === 'admin', 403);
        abort_unless($riskAcceptance->status === 'pending', 422, 'Bu so‘rov avval ko‘rib chiqilgan.');
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])], 'decision_note' => ['nullable', 'string', 'max:2000']]);

        DB::transaction(function () use ($request, $riskAcceptance, $data, $workflow): void {
            $riskAcceptance->update(['status' => $data['decision'], 'approved_by' => $request->user()->id, 'decided_at' => now(), 'decision_note' => $data['decision_note'] ?? null]);
            if ($data['decision'] === 'approved') {
                $workflow->transition($riskAcceptance->finding, 'risk_accepted', $request->user(), $data['decision_note'] ?? 'Xavfni qabul qilish administrator tomonidan tasdiqlandi.');
            }
        });
        $activity->record($request, $request->user(), 'risk.decided', $riskAcceptance, ['decision' => $data['decision']]);

        return back()->with('toast', ['type' => 'success', 'message' => $data['decision'] === 'approved' ? 'Xavf qabul qilindi.' : 'So‘rov rad etildi.']);
    }
}
