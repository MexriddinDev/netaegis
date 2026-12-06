<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Finding;
use App\Models\RiskAcceptance;
use App\Notifications\RiskAcceptanceExpiredNotification;
use App\Notifications\SlaFindingNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class CheckSlaCommand extends Command
{
    protected $signature = 'sla:check';

    protected $description = 'SLA eslatmalarini yuboradi va muddati tugagan xavf qabulini yopadi';

    public function handle(): int
    {
        RiskAcceptance::query()->where('status', 'approved')->whereDate('expires_at', '<=', today())->with(['finding', 'requester'])->each(function (RiskAcceptance $acceptance): void {
            DB::transaction(function () use ($acceptance): void {
                $acceptance->update(['status' => 'expired']);
                $finding = $acceptance->finding;
                if ($finding && $finding->status === 'risk_accepted') {
                    $finding->update(['status' => 'confirmed', 'closed_at' => null]);
                    $finding->comments()->create(['type' => 'system', 'body' => 'Xavfni qabul qilish muddati tugadi. Zaiflik qayta tasdiqlandi.', 'meta' => ['from' => 'risk_accepted', 'to' => 'confirmed']]);
                    DB::table('activity_logs')->insert(['action' => 'finding.risk_acceptance_expired', 'subject_type' => Finding::class, 'subject_id' => $finding->id, 'properties' => json_encode(['risk_acceptance_id' => $acceptance->id]), 'created_at' => now()]);
                    $acceptance->requester?->notify(new RiskAcceptanceExpiredNotification($finding));
                }
            });
        });

        Finding::query()->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest'])->whereNotNull('due_date')->whereDate('due_date', '<=', today()->addDay())->with(['assignee', 'reporter'])->each(function (Finding $finding): void {
            $recipient = $finding->assignee ?? $finding->reporter;
            if (! $recipient) {
                return;
            }
            $alreadySent = $recipient->notifications()->where('type', SlaFindingNotification::class)->whereDate('created_at', today())->where('data->finding_id', $finding->id)->exists();
            if (! $alreadySent) {
                $recipient->notify(new SlaFindingNotification($finding, $finding->due_date->isPast()));
            }
        });

        return self::SUCCESS;
    }
}
