<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Exports\FindingsExport;
use App\Models\Finding;
use App\Models\Report;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;

final class ReportBuilder
{
    public function generate(Report $report): string
    {
        $findings = Finding::with(['assets:id,name,ip_address', 'assignee:id,name'])->when($report->audit_id, fn ($query) => $query->where('audit_id', $report->audit_id))->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest', 'risk_accepted'])->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 ELSE 5 END")->get();
        $path = 'reports/'.now()->format('Y/m').'/report-'.$report->id.'.'.($report->format === 'xlsx' ? 'xlsx' : $report->format);
        if ($report->format === 'pdf') {
            $pdf = Pdf::loadView('reports.document', ['report' => $report, 'findings' => $findings, 'generatedAt' => now()])->setPaper('a4');
            Storage::disk('local')->put($path, $pdf->output());
        } elseif ($report->format === 'xlsx') {
            ExcelFacade::store(new FindingsExport($findings), $path, 'local', Excel::XLSX);
        } else {
            ExcelFacade::store(new FindingsExport($findings), $path, 'local', Excel::CSV);
        }

        return $path;
    }
}
