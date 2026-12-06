<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Models\Finding;
use App\Models\User;
use App\Notifications\FindingStatusChangedNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FindingWorkflow
{
    private const TRANSITIONS = [
        'new' => ['confirmed' => ['admin', 'auditor'], 'false_positive' => ['admin', 'auditor']],
        'confirmed' => ['in_progress' => ['admin', 'auditor', 'engineer'], 'false_positive' => ['admin', 'auditor'], 'risk_accepted' => ['admin']],
        'in_progress' => ['retest' => ['admin', 'engineer'], 'confirmed' => ['admin', 'auditor', 'engineer'], 'risk_accepted' => ['admin']],
        'retest' => ['closed' => ['admin', 'auditor'], 'in_progress' => ['admin', 'auditor']],
        'closed' => ['confirmed' => ['admin', 'auditor']], 'risk_accepted' => ['confirmed' => ['admin', 'auditor']],
        'false_positive' => ['confirmed' => ['admin', 'auditor']],
    ];

    public function transition(Finding $finding, string $to, User $actor, ?string $reason = null, bool $successfulRescan = false): Finding
    {
        $from = $finding->status;
        $roles = self::TRANSITIONS[$from][$to] ?? null;
        if ($roles === null || ($to === 'risk_accepted' && ! $finding->riskAcceptances()->where('status', 'approved')->exists())) {
            throw ValidationException::withMessages(['status' => 'Bu holatga to‘g‘ridan-to‘g‘ri o‘tib bo‘lmaydi.']);
        }
        $role = $actor->role instanceof Role ? $actor->role->value : (string) $actor->role;
        if ($role === 'engineer' && in_array($to, ['in_progress', 'retest', 'confirmed'], true) && $finding->assignee_id !== $actor->id) {
            $roles = [];
        }
        if (! in_array($role, $roles, true)) {
            throw new AuthorizationException('Bu amal uchun ruxsat yo‘q.');
        }
        $requiresReason = in_array("$from>$to", ['new>false_positive', 'confirmed>false_positive', 'in_progress>retest', 'retest>in_progress', 'closed>confirmed', 'false_positive>confirmed'], true);
        if (($requiresReason || ($from === 'retest' && $to === 'closed' && ! $successfulRescan)) && blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Bu holat o‘zgarishi uchun izoh majburiy.']);
        }

        return DB::transaction(function () use ($finding, $from, $to, $actor, $reason): Finding {
            $finding->status = $to;
            $finding->closed_at = $to === 'closed' ? now() : null;
            $finding->confirmed_at = $to === 'confirmed' ? now() : $finding->confirmed_at;
            if ($from === 'closed' && $to === 'confirmed') {
                $finding->reopened_count++;
            }
            $finding->save();
            $finding->comments()->create(['user_id' => $actor->id, 'type' => 'status_change', 'body' => $reason ?: "Holat $from dan $to ga o‘zgartirildi", 'meta' => ['from' => $from, 'to' => $to]]);
            DB::table('activity_logs')->insert(['user_id' => $actor->id, 'action' => 'finding.status_changed', 'subject_type' => Finding::class, 'subject_id' => $finding->id, 'properties' => json_encode(['from' => $from, 'to' => $to]), 'ip' => request()->ip(), 'user_agent' => request()->userAgent(), 'created_at' => now()]);

            $finding->loadMissing(['assignee', 'reporter']);
            foreach (collect([$finding->assignee, $finding->reporter])->filter()->unique('id') as $recipient) {
                if ($recipient->id !== $actor->id) {
                    $recipient->notify(new FindingStatusChangedNotification($finding, $from, $to));
                }
            }

            return $finding->refresh();
        });
    }
}
