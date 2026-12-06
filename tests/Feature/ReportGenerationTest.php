<?php

use App\Enums\Role;
use App\Jobs\GenerateReportJob;
use App\Models\Report;
use App\Models\User;
use App\Services\Reports\ReportBuilder;
use Illuminate\Support\Facades\Storage;

it('generates a downloadable Uzbek PDF report', function (): void {
    Storage::fake('local');
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $report = Report::create(['type' => 'executive', 'format' => 'pdf', 'title' => 'Xavfsizlik hisoboti', 'options' => [], 'status' => 'queued', 'generated_by' => $auditor->id]);
    (new GenerateReportJob($report->id))->handle(app(ReportBuilder::class));
    $report->refresh();
    expect($report->status)->toBe('ready')->and($report->path)->not->toBeNull();
    $pdf = Storage::disk('local')->get($report->path);
    expect(substr($pdf, 0, 4))->toBe('%PDF');
});

it('generates an XLSX workbook in the PHP runtime with zip support', function (): void {
    if (! extension_loaded('zip')) {
        $this->markTestSkipped('XLSX eksporti PHP zip kengaytmasi bor runtime’da tekshiriladi.');
    }

    Storage::fake('local');
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $report = Report::create(['type' => 'technical', 'format' => 'xlsx', 'title' => 'Texnik hisobot', 'options' => [], 'status' => 'queued', 'generated_by' => $auditor->id]);

    (new GenerateReportJob($report->id))->handle(app(ReportBuilder::class));

    $report->refresh();
    expect($report->status)->toBe('ready')->and($report->path)->not->toBeNull();
    expect(Storage::disk('local')->get($report->path))->toStartWith("PK\x03\x04");
});
