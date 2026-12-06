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
