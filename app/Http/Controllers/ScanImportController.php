<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Asset;
use App\Models\AssetService;
use App\Models\Scan;
use App\Services\FindingFactory;
use App\Services\Scanner\Import\CsvFindingImporter;
use App\Services\Scanner\Import\NmapXmlImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ScanImportController extends Controller
{
    public function create(): Response
    {
        abort_unless(in_array(request()->user()->role, [Role::Admin, Role::Auditor], true), 403);

        return Inertia::render('Scans/Import');
    }

    public function nmap(Request $request, NmapXmlImporter $importer): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, [Role::Admin, Role::Auditor], true), 403);
        $data = $request->validate(['file' => ['required', 'file', 'max:10240', 'mimetypes:text/xml,application/xml,text/plain']]);
        $result = $importer->parse(file_get_contents($data['file']->getRealPath()) ?: '');
        $scan = Scan::create(['name' => 'Nmap XML import · '.now()->format('Y-m-d H:i'), 'type' => 'import', 'driver' => 'import', 'status' => 'completed', 'progress' => 100, 'total_targets' => $result['hosts']->count() + count($result['unknown_ips']), 'done_targets' => $result['hosts']->count(), 'started_by' => $request->user()->id, 'started_at' => now(), 'finished_at' => now(), 'summary' => ['hosts_up' => $result['hosts']->count(), 'open_ports' => $result['hosts']->sum(fn ($host) => count($host['services'])), 'findings_new' => 0, 'findings_resolved' => 0]]);
        foreach ($result['hosts'] as $host) {
            $asset = $host['asset'];
            $scan->targets()->create(['asset_id' => $asset->id, 'status' => 'done', 'finished_at' => now(), 'result' => ['services' => $host['services']]]);
            foreach ($host['services'] as $service) {
                AssetService::updateOrCreate(['asset_id' => $asset->id, 'port' => $service['port'], 'protocol' => $service['protocol']], [...$service, 'first_seen_at' => now(), 'last_seen_at' => now(), 'scan_id' => $scan->id]);
            }
        }
        foreach ($result['unknown_ips'] as $ip) {
            $scan->logs()->create(['level' => 'warn', 'message' => "$ip manzili inventarda topilmadi.", 'created_at' => now()]);
        }
        $scan->logs()->create(['level' => 'success', 'message' => 'Nmap XML import yakunlandi.', 'created_at' => now()]);

        return to_route('scans.show', $scan)->with('toast', ['type' => 'success', 'message' => 'Nmap XML natijalari import qilindi.']);
    }

    public function previewCsv(Request $request, CsvFindingImporter $importer): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [Role::Admin, Role::Auditor], true), 403);
        $data = $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:csv,txt']]);

        return response()->json($importer->inspect(file_get_contents($data['file']->getRealPath()) ?: ''));
    }

    public function csv(Request $request, CsvFindingImporter $importer, FindingFactory $factory): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, [Role::Admin, Role::Auditor], true), 403);
        $data = $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:csv,txt'], 'mapping' => ['required', 'array'], 'mapping.*' => ['required', 'string', 'max:120']]);
        $rows = $importer->parse(file_get_contents($data['file']->getRealPath()) ?: '', $data['mapping']);
        $unknown = [];
        foreach ($rows as $row) {
            $asset = Asset::where('ip_address', $row['host'])->first();
            if (! $asset) {
                $unknown[] = $row['host'];

                continue;
            }
            $finding = $factory->record(['title' => $row['title'], 'description' => $row['description'], 'recommendation' => $row['recommendation'] ?: 'Import qilingan manbada tuzatish tavsiyasi berilmagan.', 'severity' => $row['severity'], 'cve_ids' => $row['cve_ids'], 'source' => 'import'], $asset, $request->user(), $row['port'], 'CSV import: '.$row['description']);
        }

        return to_route('findings.index')->with('toast', ['type' => 'success', 'message' => count($rows) - count($unknown).' ta zaiflik import qilindi; '.count(array_unique($unknown)).' ta IP inventarda topilmadi.']);
    }
}
