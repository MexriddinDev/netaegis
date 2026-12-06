<?php

declare(strict_types=1);

namespace App\Services\Scanner;

use App\Models\Asset;

final class RuleEngine
{
    private const DATABASE_PORTS = [1433, 1521, 27017, 3306, 5432, 6379, 9200, 11211];

    /** @param list<array{port:int,protocol:string,state:string,banner:?string}> $services
     *  @return list<array{rule_id:string,title:string,severity:string,recommendation:string,port:?int,evidence:string}> */
    public function evaluate(Asset $asset, array $services, array $metadata = []): array
    {
        $ports = collect($services)->where('protocol', 'tcp')->where('state', 'open')->pluck('port')->map(fn ($port) => (int) $port)->unique()->values()->all();
        $zone = $asset->segment?->zone;
        $findings = [];
        $add = function (string $id, string $title, string $severity, string $recommendation, ?int $port, string $evidence) use (&$findings): void {
            $findings[] = compact('id', 'title', 'severity', 'recommendation', 'port', 'evidence') + ['rule_id' => $id];
        };
        $has = fn (int $port): bool => in_array($port, $ports, true);
        if ($has(23)) {
            $add('NA-SVC-001', 'Telnet xizmati ochiq', 'critical', 'Telnet’ni o‘chiring, SSH (kalit bilan) dan foydalaning', 23, 'TCP/23 ochiq.');
        }
        if ($has(21)) {
            $add('NA-SVC-002', 'Shifrlanmagan FTP xizmati', 'high', 'SFTP yoki FTPS ga o‘ting, anonim kirishni taqiqlang', 21, 'TCP/21 ochiq.');
        }
        if ($has(445) && ($asset->type !== 'server' || in_array($zone, ['lan', 'guest', 'dmz'], true))) {
            $add('NA-SVC-003', 'SMB xizmati keraksiz ochiq', 'high', 'SMBv1’ni o‘chiring, SMB imzosini yoqing, kirishni cheklang', 445, 'TCP/445 ochiq.');
        }
        if ($has(3389)) {
            $add('NA-SVC-004', 'RDP to‘g‘ridan-to‘g‘ri ochiq', 'high', 'VPN orqali kirish, NLA va MFA yoqing', 3389, 'TCP/3389 ochiq.');
        }
        foreach ([5900, 5901] as $port) {
            if ($has($port)) {
                $add('NA-SVC-005', 'VNC xizmati ochiq', 'high', 'Tunnel yoki VPN orqali kiriting, kuchli parol ishlating', $port, "TCP/$port ochiq.");
            }
        }
        if ($asset->type !== 'database' && ! in_array($zone, ['dmz', 'lan', 'guest'], true)) {
            foreach (self::DATABASE_PORTS as $port) {
                if ($has($port)) {
                    $add('NA-SVC-006', 'Ma’lumotlar bazasi porti keraksiz ochiq', 'high', 'Faqat ilova serveridan ruxsat bering, firewall qoidasi qo‘shing', $port, "TCP/$port ochiq.");
                }
            }
        }
        foreach ([513, 514, 69, 139] as $port) {
            if ($has($port)) {
                $add('NA-SVC-007', 'Eskirgan yoki keraksiz tarmoq xizmati', 'medium', 'Xizmatni o‘chiring yoki firewall’da bloklang', $port, "TCP/$port ochiq.");
            }
        }
        if ($has(80) && in_array($asset->type, ['router', 'switch', 'firewall', 'access_point'], true)) {
            $add('NA-SVC-008', 'Boshqaruv paneli shifrlanmagan (HTTP)', 'medium', 'HTTPS yoqing va HTTP’ni o‘chiring', 80, 'TCP/80 ochiq.');
        }
        foreach ($services as $service) {
            if (($service['port'] ?? null) === 22 && str_starts_with((string) ($service['banner'] ?? ''), 'SSH-1.')) {
                $add('NA-SVC-009', 'Eskirgan SSH protokoli (v1)', 'high', 'SSH v2 ga o‘ting', 22, 'SSH banneri SSH-1 bilan boshlanadi.');
            }
        }
        if (count($ports) > 15) {
            $add('NA-SVC-010', 'Hujum yuzasi juda katta', 'medium', 'Keraksiz portlarni yoping', null, count($ports).' ta TCP port ochiq.');
        }
        foreach (($metadata['tls'] ?? []) as $port => $certificate) {
            if (! is_array($certificate)) {
                continue;
            }
            $expiresAt = $certificate['expires_at'] ?? null;
            if (is_int($expiresAt) && $expiresAt < now()->timestamp) {
                $add('NA-TLS-001', 'TLS sertifikat muddati tugagan', 'high', 'Sertifikatni yangilang', (int) $port, 'TLS sertifikati amal qilish muddati tugagan.');
            } elseif (is_int($expiresAt) && $expiresAt < now()->addDays(30)->timestamp) {
                $add('NA-TLS-002', 'TLS sertifikat tez orada tugaydi', 'medium', 'Sertifikatni avtomatik yangilashni sozlang', (int) $port, 'TLS sertifikatining amal qilishiga 30 kundan kam qoldi.');
            }
            if (($certificate['self_signed'] ?? false) === true) {
                $add('NA-TLS-003', 'O‘z-o‘zidan imzolangan TLS sertifikati', 'medium', 'Ishonchli CA sertifikatiga almashtiring', (int) $port, 'Sertifikat issuer va subject qiymatlari bir xil.');
            }
            if (($certificate['hostname_match'] ?? true) === false) {
                $add('NA-TLS-004', 'TLS sertifikat nomi mos emas', 'low', 'Sertifikatni to‘g‘ri hostname yoki IP uchun qayta chiqaring', (int) $port, 'Sertifikat aktiv hostname yoki IP manziliga mos kelmadi.');
            }
        }
        $httpsPorts = array_values(array_filter(array_map('intval', array_keys($metadata['web'] ?? [])), fn (int $port): bool => in_array($port, [443, 8443, 9443], true)));
        foreach ($httpsPorts as $httpsPort) {
            $headers = array_change_key_case($metadata['web'][$httpsPort]['headers'] ?? [], CASE_LOWER);
            if (! isset($headers['strict-transport-security'])) {
                $add('NA-WEB-001', 'HSTS sarlavhasi yo‘q', 'low', 'Strict-Transport-Security sarlavhasini qo‘shing', $httpsPort, 'HTTPS javobida HSTS sarlavhasi topilmadi.');
            }
            $csp = $headers['content-security-policy'] ?? '';
            if ($csp === '') {
                $add('NA-WEB-002', 'Content-Security-Policy sarlavhasi yo‘q', 'low', 'Veb-ilovaga mos CSP siyosatini sozlang', $httpsPort, 'HTTPS javobida CSP sarlavhasi topilmadi.');
            }
            if (! isset($headers['x-frame-options']) && ! str_contains(strtolower($csp), 'frame-ancestors')) {
                $add('NA-WEB-003', 'Clickjacking himoyasi yo‘q', 'low', 'X-Frame-Options yoki CSP frame-ancestors qo‘shing', $httpsPort, 'X-Frame-Options hamda CSP frame-ancestors topilmadi.');
            }
            if (strtolower($headers['x-content-type-options'] ?? '') !== 'nosniff') {
                $add('NA-WEB-004', 'MIME sniffing himoyasi yo‘q', 'low', 'X-Content-Type-Options: nosniff sarlavhasini qo‘shing', $httpsPort, 'X-Content-Type-Options: nosniff topilmadi.');
            }
            foreach (['server', 'x-powered-by'] as $headerName) {
                if (isset($headers[$headerName]) && preg_match('/\d+(?:\.\d+)+/', $headers[$headerName])) {
                    $add('NA-WEB-005', 'Dastur versiyasi oshkor bo‘lyapti', 'low', 'Server va X-Powered-By versiya ma’lumotini yashiring', $httpsPort, $headerName.': '.$headers[$headerName]);
                    break;
                }
            }
        }
        if ($has(80) && $has(443) && ! ($metadata['web'][80]['redirects_https'] ?? false)) {
            $add('NA-WEB-006', 'HTTP dan HTTPS ga yo‘naltirish yo‘q', 'medium', 'HTTP so‘rovlarini HTTPS ga 301 yo‘naltiring', 80, 'TCP/80 va TCP/443 ochiq, ammo HTTP javobi HTTPS manziliga yo‘naltirmadi.');
        }
        if (filled($asset->os) && $this->isEol($asset->os)) {
            $add('NA-ASSET-001', 'Qo‘llab-quvvatlash muddati tugagan OS', 'high', 'Tizimni qo‘llab-quvvatlanadigan versiyaga yangilang', null, "OS: {$asset->os}.");
        }
        if (in_array($asset->type, ['router', 'switch', 'firewall', 'access_point'], true) && blank($asset->firmware_version)) {
            $add('NA-ASSET-002', 'Firmware versiyasi noma’lum', 'low', 'Firmware versiyasini aniqlang va inventarga kiriting', null, 'Inventarda firmware versiyasi yo‘q.');
        }

        return array_map(function (array $finding): array {
            $finding['id'] = $finding['rule_id'];

            return $finding;
        }, $findings);
    }

    private function isEol(string $os): bool
    {
        foreach (config('netaegis.os_end_of_life', []) as $candidate) {
            if (str_contains(mb_strtolower($os), mb_strtolower($candidate))) {
                return true;
            }
        }

        return false;
    }
}
