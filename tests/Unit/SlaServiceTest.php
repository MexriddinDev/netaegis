<?php

use App\Services\SlaService;
use Carbon\Carbon;

it('assigns severity based SLA due dates', function (): void {
    $created = Carbon::parse('2026-12-01 10:00:00');
    expect(app(SlaService::class)->dueDate('critical', $created)->toDateString())->toBe('2026-12-04')
        ->and(app(SlaService::class)->dueDate('info', $created))->toBeNull();
});

it('marks only open findings overdue', function (): void {
    $service = app(SlaService::class);
    $due = Carbon::parse('2026-12-01');
    expect($service->isOverdue($due, 'confirmed', Carbon::parse('2026-12-02')))->toBeTrue()
        ->and($service->isOverdue($due, 'closed', Carbon::parse('2026-12-02')))->toBeFalse();
});
