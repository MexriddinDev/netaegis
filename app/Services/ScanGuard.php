<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Asset;
use Illuminate\Validation\ValidationException;

final class ScanGuard
{
    public function __construct(private readonly SettingService $settings) {}

    public function authorize(Asset $asset): void
    {
        if (! $asset->scan_authorized) {
            throw ValidationException::withMessages(['asset' => 'Aktivni skanerlash uchun ruxsat qayd etilmagan.']);
        }
        $ip = $asset->ip_address;
        if (! $ip || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw ValidationException::withMessages(['asset' => 'Skanerlash uchun IP manzil noto‘g‘ri.']);
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw ValidationException::withMessages(['asset' => 'Skanerlash uchun faqat IPv4 manzillar qabul qilinadi.']);
        }
        $private = $this->inCidr($ip, '10.0.0.0/8') || $this->inCidr($ip, '172.16.0.0/12') || $this->inCidr($ip, '192.168.0.0/16') || $this->inCidr($ip, '127.0.0.0/8');
        $reserved = $this->inCidr($ip, '169.254.0.0/16') || $this->inCidr($ip, '0.0.0.0/8') || $this->inCidr($ip, '224.0.0.0/4') || $this->inCidr($ip, '240.0.0.0/4') || $ip === '255.255.255.255';
        if ($reserved) {
            throw ValidationException::withMessages(['asset' => 'Ushbu IP diapazonini skanerlash taqiqlangan.']);
        }
        if (! $private && ! (bool) $this->settings->get('allow_public_scan', config('netaegis.allow_public_scan', false))) {
            throw ValidationException::withMessages(['asset' => 'Ochiq IP manzillarni skanerlash sozlamada o‘chirilgan.']);
        }
    }

    private function inCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr);
        $address = ip2long($ip);
        $network = ip2long($subnet);
        if ($address === false || $network === false) {
            return false;
        }
        $mask = -1 << (32 - (int) $bits);

        return ($address & $mask) === ($network & $mask);
    }
}
