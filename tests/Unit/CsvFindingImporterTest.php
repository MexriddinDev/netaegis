<?php

use App\Services\Scanner\Import\CsvFindingImporter;

it('parses supported CSV finding exports', function (): void {
    $csv = "Host,Port,Name,Severity,Description,Solution,CVE\n10.1.2.3,443,Weak TLS,High,Certificate issue,Renew it,CVE-2024-1111;CVE-2024-2222\n";
    $rows = app(CsvFindingImporter::class)->parse($csv);
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['host'])->toBe('10.1.2.3')
        ->and($rows[0]['severity'])->toBe('high')
        ->and($rows[0]['cve_ids'])->toBe(['CVE-2024-1111', 'CVE-2024-2222']);
});

it('inspects headers and imports CSV files with explicit column mapping', function (): void {
    $csv = "Ip Address,Service,Title,Risk,Details,Fix,References\n10.1.2.3,443,Weak TLS,High,Certificate issue,Renew it,CVE-2024-1111\n";
    $importer = app(CsvFindingImporter::class);
    $inspection = $importer->inspect($csv);
    expect($inspection['headers'])->toBe(['Ip Address', 'Service', 'Title', 'Risk', 'Details', 'Fix', 'References'])
        ->and($inspection['preview'])->toHaveCount(1);
    $rows = $importer->parse($csv, ['host' => 'Ip Address', 'port' => 'Service', 'name' => 'Title', 'severity' => 'Risk', 'description' => 'Details', 'solution' => 'Fix', 'cve' => 'References']);
    expect($rows[0]['host'])->toBe('10.1.2.3')->and($rows[0]['title'])->toBe('Weak TLS');
});
