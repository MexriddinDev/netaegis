<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Exports\FindingsExport;
use App\Models\Asset;
use App\Models\Audit;
use App\Models\Finding;
use App\Models\Report;
use App\Services\SecurityScore;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;

final class ReportBuilder
{
    public function generate(Report $report): string
    {
        $findings = Finding::with(['assets:id,name,ip_address', 'assignee:id,name'])->when($report->audit_id, fn ($query) => $query->where('audit_id', $report->audit_id))->whereIn('status', ['new', 'confirmed', 'in_progress', 'retest', 'risk_accepted'])->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 ELSE 5 END")->get();
        $audit = $report->audit_id ? Audit::with(['assets', 'controls'])->find($report->audit_id) : null;
        $assets = $audit?->assets ?? Asset::active()->get();
        $scoreService = app(SecurityScore::class);
        $score = $audit?->final_score ?? $scoreService->calculate($assets, $findings);
        $controlCounts = collect(['compliant' => 0, 'partial' => 0, 'non_compliant' => 0]);
        foreach ($audit?->controls ?? [] as $control) {
            if ($controlCounts->has($control->pivot->status)) {
                $controlCounts[$control->pivot->status]++;
            }
        }
        $controlTotal = max(1, $controlCounts->sum());
        $summary = match ($report->type) {
            'technical' => 'Texnik ko‘rik natijalari, aniqlangan zaifliklar, dalillar va tuzatish tavsiyalari keltirilgan.',
            'remediation' => 'Topilmalar jiddiyligi va bartaraf etish muddatlari bo‘yicha ustuvorlashtirildi.',
            'compliance' => 'Audit nazoratlari bo‘yicha muvofiqlik holati hamda unga bog‘liq zaifliklar jamlandi.',
            default => 'Umumiy xavfsizlik holati va rahbariyat e‘tiborini talab qiladigan ustuvor xatarlar jamlandi.',
        };
        $nextSteps = [];
        if ($findings->whereIn('severity', ['critical', 'high'])->isNotEmpty()) {
            $nextSteps[] = 'Kritik va yuqori zaifliklarni belgilangan muddatda yopish.';
        }
        if ($findings->contains(fn ($finding) => $finding->rule_id === 'NA-ASSET-001')) {
            $nextSteps[] = 'Qo‘llab-quvvatlash muddati tugagan tizimlarni yangilash yoki alohida segmentga ajratish.';
        }
        if ($findings->contains(fn ($finding) => str_starts_with((string) $finding->rule_id, 'NET-SEG-'))) {
            $nextSteps[] = 'Tarmoq segmentatsiyasini qayta ko‘rib chiqish.';
        }
        if ($findings->contains(fn ($finding) => str_starts_with((string) $finding->rule_id, 'NET-ACC-'))) {
            $nextSteps[] = 'Kirish boshqaruvini kuchaytirish: standart parollarni almashtirish va MFA yoqish.';
        }
        $nextSteps[] = 'Tuzatishlardan so‘ng '.now()->addDays(90)->format('d.m.Y').' gacha takroriy tekshiruv o‘tkazish.';
        $path = 'reports/'.now()->format('Y/m').'/report-'.$report->id.'.'.($report->format === 'xlsx' ? 'xlsx' : $report->format);
        if ($report->format === 'pdf') {
            $pdf = Pdf::loadView('reports.document', ['report' => $report, 'audit' => $audit, 'findings' => $findings, 'generatedAt' => now(), 'summary' => $summary, 'score' => $score, 'grade' => $scoreService->grade($score), 'assetCount' => $assets->count(), 'controlCount' => $audit?->controls->count() ?? 0, 'controlCounts' => $controlCounts, 'controlTotal' => $controlTotal, 'criticalSlaDays' => config('netaegis.sla_days.critical', 3), 'nextSteps' => $nextSteps])->setPaper('a4');
            Storage::disk('local')->put($path, $pdf->output());
        } elseif ($report->format === 'xlsx') {
            ExcelFacade::store(new FindingsExport($findings), $path, 'local', Excel::XLSX);
        } else {
            ExcelFacade::store(new FindingsExport($findings), $path, 'local', Excel::CSV);
        }

        return $path;
    }
}
