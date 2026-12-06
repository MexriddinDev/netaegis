<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Jobs\GenerateReportJob;
use App\Models\Audit;
use App\Models\Report;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Reports/Index', ['reports' => Report::with(['generator:id,name', 'audit:id,title'])->latest()->paginate(15), 'canCreate' => request()->user()->role->canGenerateReports()]);
    }

    public function create(): Response
    {
        abort_unless(request()->user()->role->canGenerateReports(), 403);

        return Inertia::render('Reports/Create', ['audits' => Audit::orderByDesc('id')->get(['id', 'code', 'title'])]);
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($request->user()->role->canGenerateReports(), 403);
        $data = $request->validate([
            'type' => ['required', Rule::in(['executive', 'technical', 'remediation', 'compliance'])],
            'format' => ['required', Rule::in(['pdf', 'xlsx', 'csv'])], 'title' => ['required', 'string', 'max:180'],
            'audit_id' => ['nullable', 'exists:audits,id'],
        ]);
        $report = Report::create([...$data, 'options' => [], 'status' => 'queued', 'generated_by' => $request->user()->id]);
        $activity->record($request, $request->user(), 'report.created', $report, ['format' => $report->format, 'type' => $report->type]);
        GenerateReportJob::dispatch($report->id)->afterCommit();

        return to_route('reports.index')->with('toast', ['type' => 'success', 'message' => 'Hisobot tayyorlanmoqda.']);
    }

    public function download(Report $report): StreamedResponse
    {
        abort_unless(request()->user()->role->canViewReports(), 403);
        abort_unless($report->status === 'ready' && $report->path && Storage::disk('local')->exists($report->path), 404);

        return Storage::disk('local')->download($report->path, Str::slug($report->title).'.'.$report->format);
    }

    public function preview(Report $report): BinaryFileResponse
    {
        abort_unless(request()->user()->role->canViewReports(), 403);
        abort_unless($report->format === 'pdf' && $report->status === 'ready' && $report->path && Storage::disk('local')->exists($report->path), 404);

        return response()->file(Storage::disk('local')->path($report->path), ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline']);
    }
}
