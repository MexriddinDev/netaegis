<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Report;
use App\Services\Reports\ReportBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class GenerateReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $reportId) {}

    public function handle(ReportBuilder $builder): void
    {
        $report = Report::findOrFail($this->reportId);
        try {
            $report->update(['status' => 'queued']);
            $path = $builder->generate($report);
            $report->update(['path' => $path, 'status' => 'ready']);
        } catch (\Throwable $exception) {
            report($exception);
            $report->update(['status' => 'failed']);
        }
    }
}
