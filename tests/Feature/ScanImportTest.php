<?php

use App\Enums\Role;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Http\UploadedFile;

it('imports Nmap results for known inventory assets', function (): void {
    $user = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'Import target', 'type' => 'server', 'ip_address' => '10.80.0.10', 'criticality' => 3, 'environment' => 'production', 'status' => 'active']);
    $xml = '<nmaprun><host><address addr="10.80.0.10" addrtype="ipv4"/><ports><port protocol="tcp" portid="22"><state state="open"/><service name="ssh"/></port></ports></host></nmaprun>';
    $file = UploadedFile::fake()->createWithContent('scan.xml', $xml);
    $this->actingAs($user)->post('/scans/import/nmap', ['file' => $file])->assertRedirect();
    $this->assertDatabaseHas('asset_services', ['asset_id' => $asset->id, 'port' => 22, 'service' => 'ssh']);
    $this->assertDatabaseHas('scans', ['type' => 'import', 'driver' => 'import', 'status' => 'completed']);
});

it('imports CSV findings only when the host exists in the inventory', function (): void {
    $user = User::factory()->create(['role' => Role::Auditor]);
    $asset = Asset::create(['name' => 'CSV target', 'type' => 'web_app', 'ip_address' => '10.80.0.20', 'criticality' => 2, 'environment' => 'production', 'status' => 'active']);
    $csv = "Host,Port,Name,Severity,Description,Solution,CVE\n10.80.0.20,443,Weak TLS,High,Certificate is expired,Replace certificate,CVE-2026-1234\n10.80.0.21,80,Unknown host,Low,Unknown,Fix,\n";
    $file = UploadedFile::fake()->createWithContent('findings.csv', $csv);
    $this->actingAs($user)->post('/scans/import/csv', ['file' => $file, 'mapping' => ['host' => 'Host', 'port' => 'Port', 'name' => 'Name', 'severity' => 'Severity', 'description' => 'Description', 'solution' => 'Solution', 'cve' => 'CVE']])->assertRedirect('/findings');
    $this->assertDatabaseHas('findings', ['title' => 'Weak TLS', 'source' => 'import', 'reporter_id' => $user->id]);
    $this->assertDatabaseCount('findings', 1);
    expect($asset->findings()->count())->toBe(1);
});
