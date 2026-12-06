<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\User;

it('creates a manual finding with impact, remediation, CVE and a server-calculated CVSS score', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Application server', 'type' => 'server', 'ip_address' => '10.30.0.10', 'criticality' => 4, 'environment' => 'production', 'status' => 'active']);

    $this->actingAs($auditor)->post('/findings', [
        'title' => 'Remote code exposure', 'description' => 'A vulnerable service is exposed.', 'impact' => 'Sensitive data may be disclosed.',
        'recommendation' => 'Upgrade the service.', 'remediation_plan' => 'Apply the vendor patch and retest.', 'severity' => 'low',
        'cvss_vector' => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H', 'cve_ids' => 'CVE-2026-1234', 'cwe' => 'CWE-79', 'asset_id' => $asset->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $finding = Finding::firstOrFail();
    expect($finding->cvss_score)->toBe('9.8')
        ->and($finding->severity)->toBe('critical')
        ->and($finding->impact)->toBe('Sensitive data may be disclosed.')
        ->and($finding->remediation_plan)->toBe('Apply the vendor patch and retest.')
        ->and($finding->cve_ids)->toBe(['CVE-2026-1234'])
        ->and($finding->cwe)->toBe('CWE-79')
        ->and($finding->assets->modelKeys())->toBe([$asset->id]);
});
