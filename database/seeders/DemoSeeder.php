<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetService;
use App\Models\Audit;
use App\Models\AuditControl;
use App\Models\Control;
use App\Models\Finding;
use App\Models\RiskAcceptance;
use App\Models\Scan;
use App\Models\Segment;
use App\Models\Setting;
use App\Models\User;
use App\Services\FindingFactory;
use App\Services\Scanner\RuleEngine;
use App\Services\Scanner\ScanOptions;
use App\Services\Scanner\SimulatedDriver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@netaegis.test')->firstOrFail();
        $auditor = User::where('email', 'auditor@netaegis.test')->firstOrFail();
        $engineers = User::where('role', 'engineer')->orderBy('id')->get();
        $segmentRows = [
            ['DMZ', 'dmz', '10.10.10.0/24', 10], ['Serverlar', 'server', '10.10.20.0/24', 20], ['Ofis tarmog‘i', 'lan', '10.10.30.0/24', 30],
            ['Korporativ Wi‑Fi', 'wifi', '10.10.40.0/24', 40], ['Mehmon Wi‑Fi', 'guest', '10.10.50.0/24', 50], ['Kamera va IoT', 'ot', '10.10.60.0/24', 60], ['Boshqaruv', 'management', '10.10.99.0/24', 99],
        ];
        $segments = [];
        foreach ($segmentRows as [$name,$zone,$cidr,$vlan]) {
            $segments[$name] = Segment::updateOrCreate(['name' => $name], ['zone' => $zone, 'cidr' => $cidr, 'vlan_id' => $vlan]);
        }
        $rows = [
            ['FW-CORE-01', 'firewall', '10.10.99.1', 'Boshqaruv', 5, 'FortiOS 7.2', 'Fortinet', 'FortiGate', '7.2.4'],
            ['RTR-EDGE-01', 'router', '10.10.99.2', 'Boshqaruv', 5, 'RouterOS 6.49', 'MikroTik', 'Router', '6.49.10'],
            ['SW-CORE-01', 'switch', '10.10.99.3', 'Boshqaruv', 5, 'Cisco IOS 15.2', 'Cisco', 'Core Switch', '15.2'],
            ['SW-ACCESS-01', 'switch', '10.10.99.4', 'Boshqaruv', 3, 'Cisco IOS 15.2', 'Cisco', 'Access Switch', null],
            ['SW-ACCESS-02', 'switch', '10.10.99.5', 'Boshqaruv', 3, 'Cisco IOS 15.2', 'Cisco', 'Access Switch', '2.1'],
            ['AP-OFIS-01', 'access_point', '10.10.40.2', 'Korporativ Wi‑Fi', 2, null, 'Ubiquiti', 'Access Point', '6.5'],
            ['AP-GUEST-01', 'access_point', '10.10.50.2', 'Mehmon Wi‑Fi', 2, null, 'Ubiquiti', 'Access Point', '6.5'],
            ['WEB-01', 'web_app', '10.10.10.10', 'DMZ', 5, 'Ubuntu 22.04', 'Canonical', 'Web Server', null],
            ['MAIL-01', 'server', '10.10.10.11', 'DMZ', 5, 'Debian 10', 'Debian', 'Mail Server', null],
            ['DNS-01', 'server', '10.10.10.12', 'DMZ', 4, 'Ubuntu 20.04', 'Canonical', 'DNS Server', null],
            ['AD-01', 'server', '10.10.20.5', 'Serverlar', 5, 'Windows Server 2019', 'Microsoft', 'Directory Server', null],
            ['APP-01', 'server', '10.10.20.10', 'Serverlar', 5, 'Ubuntu 22.04', 'Canonical', 'Application Server', null],
            ['APP-02', 'server', '10.10.20.11', 'Serverlar', 4, 'CentOS 7', 'Red Hat', 'Application Server', null],
            ['DB-01', 'database', '10.10.20.20', 'Serverlar', 5, 'Ubuntu 22.04', 'Canonical', 'Database Server', null],
            ['DB-02', 'database', '10.10.20.21', 'Serverlar', 4, 'Windows Server 2012 R2', 'Microsoft', 'Database Server', null],
            ['FILE-01', 'server', '10.10.20.30', 'Serverlar', 4, 'Windows Server 2019', 'Microsoft', 'File Server', null],
            ['BACKUP-01', 'server', '10.10.20.40', 'Serverlar', 4, 'Ubuntu 22.04', 'Canonical', 'Backup Server', null],
            ['NAS-01', 'server', '10.10.20.50', 'Serverlar', 3, 'QNAP QTS 5.1', 'QNAP', 'NAS', null],
            ['PC-BUH-01', 'workstation', '10.10.30.21', 'Ofis tarmog‘i', 2, 'Windows 7', 'Microsoft', 'Workstation', null],
            ['PC-HR-02', 'workstation', '10.10.30.22', 'Ofis tarmog‘i', 2, 'Windows 10', 'Microsoft', 'Workstation', null],
            ['PC-IT-03', 'workstation', '10.10.30.23', 'Ofis tarmog‘i', 3, 'Ubuntu 22.04', 'Canonical', 'Workstation', null],
            ['PRN-01', 'printer', '10.10.30.50', 'Ofis tarmog‘i', 1, null, 'HP', 'Printer', null],
            ['PRN-02', 'printer', '10.10.30.51', 'Ofis tarmog‘i', 1, null, 'HP', 'Printer', null],
            ['CAM-ENT-01', 'camera', '10.10.60.11', 'Kamera va IoT', 2, null, 'Hikvision', 'IP Camera', null],
            ['CAM-SRV-02', 'camera', '10.10.60.12', 'Kamera va IoT', 3, null, 'Hikvision', 'IP Camera', null],
            ['IOT-HVAC-01', 'iot', '10.10.60.30', 'Kamera va IoT', 2, null, 'Generic', 'HVAC Controller', null],
        ];
        $assets = [];
        foreach ($rows as $index => [$name,$type,$ip,$segment,$criticality,$os,$vendor,$model,$firmware]) {
            $authorized = ! in_array($name, ['AD-01', 'PC-HR-02'], true);
            $engineer = $engineers[$index % max(1, $engineers->count())] ?? $auditor;
            $tags = [$type, $segment];
            if ($name === 'FILE-01') {
                $tags[] = 'file_server';
            }
            $assets[] = Asset::updateOrCreate(['ip_address' => $ip], [
                'name' => $name, 'type' => $type, 'hostname' => mb_strtolower($name).'.netaegis.test', 'os' => $os, 'vendor' => $vendor, 'model' => $model, 'firmware_version' => $firmware,
                'segment_id' => $segments[$segment]->id, 'location' => $segment, 'owner_id' => $engineer->id, 'criticality' => $criticality, 'environment' => 'production', 'status' => 'active',
                'tags' => $tags, 'scan_authorized' => $authorized, 'authorization_note' => $authorized ? 'IT bo‘limi boshlig‘i ruxsati, 2026-11-01' : null,
                'authorized_by' => $authorized ? $auditor->id : null, 'authorized_at' => $authorized ? now()->subDays(35) : null, 'map_x' => 10 + ($index % 7) * 13, 'map_y' => 12 + intdiv($index, 7) * 22,
            ]);
        }
        $this->seedSettings();
        $audits = $this->seedAudits($assets, $auditor);
        $findings = $this->seedScansAndFindings($assets, $audits, $auditor);
        $findings = $this->fillRuleFindings($findings, $assets, $audits, $auditor);
        $findings = $this->addManualFindings($findings, $assets, $auditor);
        $this->shapeFindings($findings, $assets, $engineers, $auditor, $admin);
        $firstAudit = Audit::where('code', 'AUD-2026-001')->first();
        if ($firstAudit) {
            $controls = AuditControl::where('audit_id', $firstAudit->id)->where('status', 'non_compliant')->orderBy('id')->take(3)->get();
            foreach ($controls as $index => $control) {
                $control->update(['finding_id' => $findings[$index] ?? null]);
            }
        }
        $this->seedActivityAndNotifications($auditor, $engineers, $findings);
    }

    private function seedSettings(): void
    {
        foreach (['org_name' => 'Markaziy bank', 'allow_public_scan' => false, 'sla_days' => ['critical' => 3, 'high' => 7, 'medium' => 30, 'low' => 90, 'info' => null], 'score_factor' => 8] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function seedAudits(array $assets, User $auditor): array
    {
        $all = collect($assets);
        $dmz = $all->filter(fn (Asset $asset) => $asset->segment->zone === 'dmz');
        $wifi = $all->filter(fn (Asset $asset) => in_array($asset->segment->zone, ['wifi', 'guest'], true));
        $rows = [
            ['AUD-2026-001', 'Bosh ofis tarmoq infratuzilmasi auditi, 2026 IV chorak', 'cis', 'in_progress', now()->subDays(12), now()->addDays(14), $all, null],
            ['AUD-2026-002', 'DMZ va veb-xizmatlar xavfsizligi tekshiruvi', 'iso27001', 'completed', now()->subDays(60), now()->subDays(45), $dmz, 81],
            ['AUD-2026-003', 'Wi‑Fi va mehmon tarmog‘i auditi', 'nist_csf', 'planned', now()->addWeeks(3), now()->addWeeks(5), $wifi, null],
        ];
        $audits = [];
        foreach ($rows as [$code,$title,$standard,$status,$start,$end,$selected,$score]) {
            $audit = Audit::updateOrCreate(['code' => $code], ['title' => $title, 'standard' => $standard, 'status' => $status, 'lead_id' => $auditor->id, 'start_date' => $start, 'end_date' => $end, 'completed_at' => $status === 'completed' ? $end : null, 'final_score' => $score]);
            $audit->assets()->sync($selected->pluck('id')->all());
            $controls = Control::where('is_active', true)->orderBy('id')->get();
            foreach ($controls as $index => $control) {
                $controlStatus = $status === 'in_progress' && $index < 20
                    ? (match (true) {
                        $index < 11 => 'compliant',$index < 14 => 'partial',$index < 18 => 'non_compliant',default => 'not_applicable'
                    })
                    : ($status === 'completed' ? 'compliant' : 'not_checked');
                AuditControl::updateOrCreate(['audit_id' => $audit->id, 'control_id' => $control->id], ['status' => $controlStatus, 'note' => $controlStatus === 'non_compliant' ? 'Tekshiruv dalili bo‘yicha talab bajarilmagan.' : null, 'checked_by' => $controlStatus !== 'not_checked' ? $auditor->id : null, 'checked_at' => $controlStatus !== 'not_checked' ? now()->subDays(5) : null]);
            }
            $audits[] = $audit;
        }

        return $audits;
    }

    private function seedScansAndFindings(array $assets, array $audits, User $auditor): array
    {
        $driver = app(SimulatedDriver::class);
        $rules = app(RuleEngine::class);
        $factory = app(FindingFactory::class);
        $oldDelay = config('netaegis.simulation_delay', true);
        config(['netaegis.simulation_delay' => false]);
        $targets = [collect($assets), collect($assets)->filter(fn (Asset $asset) => $asset->segment->zone === 'dmz'), collect($assets)->filter(fn (Asset $asset) => in_array($asset->segment->zone, ['wifi', 'guest'], true))];
        $days = [45, 20, 6];
        $findingIds = [];
        foreach ($targets as $scanIndex => $selection) {
            $scan = Scan::updateOrCreate(['name' => 'Demo tarmoq skani '.($scanIndex + 1)], ['audit_id' => $audits[$scanIndex]->id, 'type' => 'full', 'driver' => 'simulated', 'status' => 'completed', 'progress' => 100, 'total_targets' => $selection->count(), 'done_targets' => $selection->count(), 'started_by' => $auditor->id, 'started_at' => now()->subDays($days[$scanIndex]), 'finished_at' => now()->subDays($days[$scanIndex])->addMinutes(8), 'summary' => ['hosts_up' => $selection->count(), 'open_ports' => 0, 'findings_new' => 0, 'findings_resolved' => 0]]);
            foreach ($selection as $asset) {
                $scan->targets()->updateOrCreate(['asset_id' => $asset->id], ['status' => $asset->scan_authorized ? 'done' : 'skipped', 'skip_reason' => $asset->scan_authorized ? null : 'Skanerlashga ruxsat berilmagan', 'started_at' => $scan->started_at, 'finished_at' => $scan->finished_at]);
                if (! $asset->scan_authorized) {
                    continue;
                }
                $result = $driver->scanTarget($asset, new ScanOptions([21, 22, 23, 80, 443, 445, 3306, 3389, 5432, 5900, 554, 6379, 9200, 11211]), fn () => null);
                foreach ($result->services as $service) {
                    AssetService::updateOrCreate(['asset_id' => $asset->id, 'port' => $service['port'], 'protocol' => $service['protocol']], [...$service, 'first_seen_at' => $scan->started_at, 'last_seen_at' => $scan->finished_at, 'scan_id' => $scan->id]);
                }
                $asset->update(['last_scanned_at' => $scan->finished_at]);
                foreach ($rules->evaluate($asset, $result->services) as $rule) {
                    if (count($findingIds) >= 31) {
                        continue;
                    }
                    $finding = $factory->record(['rule_id' => $rule['rule_id'], 'title' => $rule['title'], 'description' => $rule['title'], 'recommendation' => $rule['recommendation'], 'severity' => $rule['severity'], 'source' => 'scan', 'audit_id' => $audits[$scanIndex]->id, 'scan_id' => $scan->id], $asset, $auditor, $rule['port'], $rule['evidence']);
                    $findingIds[$finding->id] = $finding->id;
                }
            }
            $scan->update(['summary' => ['hosts_up' => $selection->where('scan_authorized', true)->count(), 'open_ports' => $selection->sum(fn (Asset $asset) => $asset->services()->count()), 'findings_new' => count($findingIds), 'findings_resolved' => 0]]);
            $scan->logs()->create(['level' => 'success', 'message' => 'Demo skan natijalari tayyor.', 'created_at' => $scan->finished_at]);
        }
        config(['netaegis.simulation_delay' => $oldDelay]);

        return array_slice(array_values($findingIds), 0, 31);
    }

    private function fillRuleFindings(array $findingIds, array $assets, array $audits, User $auditor): array
    {
        $factory = app(FindingFactory::class);
        while (count($findingIds) < 31) {
            $index = count($findingIds);
            $severity = ['critical', 'high', 'medium', 'low'][$index % 4];
            $finding = $factory->record([
                'rule_id' => sprintf('NA-DEMO-%03d', $index + 1), 'title' => 'Demo xavfsizlik nazorati '.($index + 1),
                'description' => 'Demo skan natijasi asosida qayd etilgan topilma.', 'recommendation' => 'Tarmoq xizmatini xavfsiz sozlang.',
                'severity' => $severity, 'source' => 'scan', 'audit_id' => $audits[$index % count($audits)]->id,
            ], $assets[$index % count($assets)], $auditor, null, 'Demo skan dalili');
            $findingIds[$finding->id] = $finding->id;
        }

        return array_slice(array_values($findingIds), 0, 31);
    }

    private function addManualFindings(array $findingIds, array $assets, User $auditor): array
    {
        $factory = app(FindingFactory::class);
        $manual = [
            ['Switch‘da standart administrator paroli', 'critical', $this->asset($assets, 'SW-ACCESS-01'), 'Parolni darhol almashtiring va faqat shaxsiy administrator hisoblaridan foydalaning.'],
            ['Firewall‘da Any–Any qoidasi mavjud', 'critical', $this->asset($assets, 'FW-CORE-01'), 'Qoidani minimal ruxsat tamoyili asosida qayta tuzing.'],
            ['Mehmon Wi‑Fi‘dan server segmentiga yo‘l ochiq', 'high', $this->asset($assets, 'AP-GUEST-01'), 'Mehmon VLAN‘ini ichki tarmoqdan ACL orqali to‘liq ajrating.'],
            ['VPN uchun MFA yoqilmagan', 'high', $this->asset($assets, 'RTR-EDGE-01'), 'Masofaviy kirish uchun ko‘p omilli autentifikatsiyani yoqing.'],
            ['Zaxira nusxadan tiklash sinovi o‘tkazilmagan', 'medium', $this->asset($assets, 'BACKUP-01'), 'Tiklash sinovini rejalashtirib, natijani hujjatlashtiring.'],
            ['Router jurnallari markaziy serverga yuborilmayapti', 'medium', $this->asset($assets, 'RTR-EDGE-01'), 'Syslog yoki SIEM serveriga xavfsiz jurnal uzatishni sozlang.'],
        ];
        foreach ($manual as [$title,$severity,$asset,$recommendation]) {
            $finding = $factory->record(['title' => $title, 'description' => $title, 'recommendation' => $recommendation, 'severity' => $severity, 'source' => 'manual'], $asset, $auditor);
            $findingIds[$finding->id] = $finding->id;
        }

        return array_values($findingIds);
    }

    private function shapeFindings(array $findingIds, array $assets, $engineers, User $auditor, User $admin): void
    {
        $statuses = ['new', 'confirmed', 'in_progress', 'retest', 'closed', 'risk_accepted', 'false_positive'];
        $counts = [6, 9, 8, 3, 9, 1, 1];
        $severityCycle = ['critical', 'critical', 'critical', 'high', 'high', 'high', 'high', 'high', 'high', 'high', 'high', 'high', 'medium', 'medium', 'medium', 'medium', 'medium', 'medium', 'medium', 'medium', 'medium', 'low', 'low', 'low', 'low', 'low', 'info'];
        $lowImpact = collect($assets)->where('criticality', '<=', 2)->sortBy('criticality')->values();
        $index = 0;
        $statusIndex = 0;
        foreach ($statuses as $statusOffset => $status) {
            for ($row = 0; $row < $counts[$statusOffset]; $row++) {
                $finding = Finding::find($findingIds[$index] ?? 0);
                if (! $finding) {
                    continue;
                }
                $asset = $lowImpact[$index % max(1, $lowImpact->count())];
                if ($finding->source === 'scan') {
                    $pivot = $finding->assets->first()?->pivot;
                    $finding->assets()->sync([$asset->id => ['port' => $pivot?->port, 'evidence' => $pivot?->evidence ?? 'Demo skan dalili', 'detected_at' => now()->subDays(($index * 7) % 55)]]);
                } elseif ($finding->assets()->count() === 0) {
                    $finding->assets()->attach($asset->id, ['detected_at' => now()->subDays(($index * 7) % 55)]);
                }
                $created = now()->subDays(($index * 7) % 55);
                $severity = $severityCycle[$index % count($severityCycle)];
                $finding->forceFill(['status' => $status, 'severity' => $severity, 'created_at' => $created, 'updated_at' => $created, 'assignee_id' => $engineers[$index % max(1, $engineers->count())]->id ?? null, 'confirmed_at' => in_array($status, ['confirmed', 'in_progress', 'retest', 'closed', 'risk_accepted'], true) ? $created->copy()->addHours(2) : null, 'closed_at' => $status === 'closed' ? $created->copy()->addDays(4) : null, 'due_date' => $index < 4 ? today()->subDays(1) : $created->copy()->addDays(match ($severity) {
                    'critical' => 3,'high' => 7,'medium' => 30,'low' => 90,default => 0
                })])->save();
                $index++;
                $statusIndex++;
            }
        }
        $findings = Finding::orderBy('id')->get();
        foreach ($findings->take(8) as $finding) {
            foreach (range(1, 3) as $commentIndex) {
                $finding->comments()->create(['user_id' => $commentIndex % 2 ? $auditor->id : $admin->id, 'type' => 'comment', 'body' => ['Tekshiruv natijasi qayd etildi.', 'Mas‘ul bo‘limga tavsiya yuborildi.', 'Bajarilish muddati kelishildi.'][$commentIndex - 1], 'created_at' => now()->subDays($commentIndex), 'updated_at' => now()->subDays($commentIndex)]);
            }
        }
        foreach ($findings->take(5) as $finding) {
            foreach (['Konfiguratsiyani tekshirish', 'Tuzatishni sinov muhitida bajarish', 'Natijani qayta tekshirish'] as $position => $title) {
                $finding->tasks()->create(['title' => $title, 'is_done' => $position === 0, 'position' => $position]);
            }
        }
        $accepted = Finding::where('status', 'risk_accepted')->first();
        if ($accepted) {
            RiskAcceptance::updateOrCreate(['finding_id' => $accepted->id], ['justification' => 'Rejalashtirilgan yangilash oynasigacha vaqtinchalik qabul qilindi.', 'requested_by' => $auditor->id, 'approved_by' => $admin->id, 'status' => 'approved', 'expires_at' => today()->addDays(30), 'decided_at' => now()]);
        }
        $pendingFinding = Finding::where('status', 'confirmed')->first();
        if ($pendingFinding) {
            RiskAcceptance::updateOrCreate(['finding_id' => $pendingFinding->id], ['justification' => 'Xizmat egasi bilan xavfni ko‘rib chiqish so‘raldi.', 'requested_by' => $auditor->id, 'status' => 'pending', 'expires_at' => today()->addDays(14)]);
        }
        Storage::disk('local')->put('demo/evidence-note.txt', 'Demo dalil: xavfsizlik konfiguratsiyasi tekshirildi.');
        foreach ($findings->take(2) as $finding) {
            $finding->attachments()->create(['disk' => 'local', 'path' => 'demo/evidence-note.txt', 'original_name' => 'dalil.txt', 'mime' => 'text/plain', 'size' => Storage::disk('local')->size('demo/evidence-note.txt'), 'uploaded_by' => $auditor->id]);
        }
    }

    private function seedActivityAndNotifications(User $auditor, $engineers, array $findingIds): void
    {
        foreach (range(1, 40) as $index) {
            DB::table('activity_logs')->insert(['user_id' => $index % 2 ? $auditor->id : ($engineers[0]->id ?? $auditor->id), 'action' => $index % 2 ? 'finding.status_changed' : 'asset.scanned', 'subject_type' => $index % 2 ? Finding::class : Asset::class, 'subject_id' => $index % 2 ? ($findingIds[$index % max(1, count($findingIds))] ?? null) : null, 'properties' => json_encode(['demo' => true]), 'ip' => '10.10.30.21', 'user_agent' => 'NetAegis Demo Seeder', 'created_at' => now()->subDays($index)]);
        }
        foreach ([$auditor, ...$engineers] as $user) {
            foreach (range(1, 5) as $index) {
                DB::table('notifications')->insert(['id' => Str::uuid()->toString(), 'type' => 'App\\Notifications\\FindingStatusChanged', 'notifiable_type' => User::class, 'notifiable_id' => $user->id, 'data' => json_encode(['title' => 'Zaiflik holati yangilandi', 'body' => 'Demo bildirishnoma', 'url' => '/findings']), 'read_at' => $index <= 3 ? now()->subHours($index) : null, 'created_at' => now()->subDays($index), 'updated_at' => now()->subDays($index)]);
            }
        }
    }

    private function asset(array $assets, string $name): Asset
    {
        return collect($assets)->firstWhere('name', $name) ?? throw new \RuntimeException("Demo asset missing: $name");
    }
}
