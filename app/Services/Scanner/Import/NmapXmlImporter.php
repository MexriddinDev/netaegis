<?php

declare(strict_types=1);

namespace App\Services\Scanner\Import;

use App\Models\Asset;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class NmapXmlImporter
{
    /** @return array{hosts:Collection,unknown_ips:list<string>} */
    public function parse(string $xml): array
    {
        if (strlen($xml) > 10 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => 'Nmap XML fayli 10 MB dan katta bo‘lmasligi kerak.']);
        }
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $xml)) {
            throw ValidationException::withMessages(['file' => 'XML DTD va entity deklaratsiyalariga ruxsat berilmaydi.']);
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $root = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOBLANKS);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (! $root || $root->getName() !== 'nmaprun') {
            throw ValidationException::withMessages(['file' => 'Nmap XML formati yaroqsiz.']);
        }
        $hosts = collect();
        $unknown = [];
        foreach ($root->host as $host) {
            $ip = null;
            foreach ($host->address as $address) {
                if ((string) $address['addrtype'] === 'ipv4') {
                    $ip = (string) $address['addr'];
                    break;
                }
            }
            if (! $ip || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
                continue;
            }
            $asset = Asset::where('ip_address', $ip)->first();
            if (! $asset) {
                $unknown[] = $ip;

                continue;
            }
            $services = [];
            foreach ($host->ports->port as $port) {
                $state = (string) $port->state['state'];
                $service = $port->service;
                $services[] = [
                    'port' => (int) $port['portid'], 'protocol' => (string) $port['protocol'], 'state' => $state,
                    'service' => isset($service['name']) ? (string) $service['name'] : null,
                    'product' => isset($service['product']) ? (string) $service['product'] : null,
                    'version' => isset($service['version']) ? (string) $service['version'] : null,
                ];
            }
            $hosts->push(['asset' => $asset, 'services' => $services]);
        }

        return ['hosts' => $hosts, 'unknown_ips' => array_values(array_unique($unknown))];
    }
}
