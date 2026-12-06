<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonInterface;

final class SlaService
{
    private const DEFAULT_DAYS = ['critical' => 3, 'high' => 7, 'medium' => 30, 'low' => 90, 'info' => null];

    public function __construct(private readonly SettingService $settings) {}

    public function days(string $severity): ?int
    {
        $days = $this->settings->get('sla_days', config('netaegis.sla_days', self::DEFAULT_DAYS));

        return $days[$severity] ?? (self::DEFAULT_DAYS[$severity] ?? null);
    }

    public function dueDate(string $severity, CarbonInterface $createdAt): ?CarbonInterface
    {
        $days = $this->days($severity);

        return $days === null ? null : $createdAt->copy()->addDays($days);
    }

    public function isOverdue(?CarbonInterface $dueDate, string $status, ?CarbonInterface $today = null): bool
    {
        return $dueDate !== null && $dueDate->lt(($today ?? now())->startOfDay()) && in_array($status, ['new', 'confirmed', 'in_progress', 'retest'], true);
    }
}
