<?php

declare(strict_types=1);

namespace App\Services\Scanner;

use App\Models\Asset;
use App\Services\ScanGuard;

final class RealDriver implements ScannerDriver
{
    public function __construct(private readonly ScanGuard $guard) {}

    public function scanTarget(Asset $asset, ScanOptions $options, callable $log): TargetResult
    {
        $this->guard->authorize($asset);
        $ports = array_values(array_unique(array_filter($options->ports, fn (int $port): bool => $port >= 1 && $port <= 65535)));
        if (count($ports) > 1024) {
            throw new \InvalidArgumentException('Bir aktiv uchun portlar soni 1024 dan oshmasin.');
        }
        $services = [];
        $metadata = ['tls' => [], 'web' => []];
        foreach ($this->openPorts($asset, $ports, $options) as $port => $socket) {
            stream_set_timeout($socket, 1);
            $banner = null;
            if (! in_array($port, [80, 8080, 8000, 8888], true)) {
                $banner = fread($socket, 256) ?: null;
            }
            fclose($socket);
            $services[] = ['port' => $port, 'protocol' => 'tcp', 'state' => 'open', 'service' => $this->serviceName($port), 'banner' => $banner ? mb_substr(trim($banner), 0, 256) : null];
            $log('success', "TCP/$port ochiq deb topildi.");
            if (in_array($port, [80, 8080, 8000, 8888], true)) {
                $metadata['web'][$port] = $this->inspectHttp($asset, $port, false, $options->timeout);
            }
            if (in_array($port, [443, 465, 636, 993, 995, 8443, 9443], true)) {
                $metadata['tls'][$port] = $this->inspectTls($asset, $port, $options->timeout);
                $metadata['web'][$port] = $this->inspectHttp($asset, $port, true, $options->timeout);
            }
        }

        return new TargetResult($services !== [], $services, $metadata);
    }

    /** @param list<int> $ports
     * @return array<int, resource>
     */
    private function openPorts(Asset $asset, array $ports, ScanOptions $options): array
    {
        $open = [];
        $limit = max(1, min(64, $options->concurrency));
        foreach (array_chunk($ports, $limit) as $batch) {
            $pending = [];
            foreach ($batch as $port) {
                $errno = 0;
                $error = '';
                $socket = @stream_socket_client('tcp://'.$asset->ip_address.':'.$port, $errno, $error, 0, STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT);
                if (! is_resource($socket)) {
                    continue;
                }
                stream_set_blocking($socket, false);
                $pending[$port] = $socket;
            }
            if ($pending === []) {
                continue;
            }

            $read = [];
            $write = array_values($pending);
            $except = array_values($pending);
            $seconds = (int) floor($options->timeout);
            $microseconds = (int) (($options->timeout - $seconds) * 1_000_000);
            @stream_select($read, $write, $except, $seconds, $microseconds);
            foreach ($pending as $port => $socket) {
                $connected = in_array($socket, $write, true) && ! in_array($socket, $except, true) && @stream_socket_get_name($socket, true) !== false;
                if ($connected) {
                    $open[$port] = $socket;
                } else {
                    fclose($socket);
                }
            }
        }

        return $open;
    }

    /** @return array{expires_at:?int,self_signed:bool,hostname_match:bool}|null */
    private function inspectTls(Asset $asset, int $port, float $timeout): ?array
    {
        $host = $asset->hostname ?: $asset->ip_address;
        $context = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $socket = @stream_socket_client('ssl://'.$asset->ip_address.':'.$port, $errno, $error, min($timeout, (float) config('netaegis.scan_connect_timeout', 2)), STREAM_CLIENT_CONNECT, $context);
        if (! is_resource($socket)) {
            return null;
        }
        $certificate = stream_context_get_params($socket)['options']['ssl']['peer_certificate'] ?? null;
        fclose($socket);
        if (! $certificate) {
            return null;
        }
        $parsed = openssl_x509_parse($certificate);
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $matches = $isIp ? openssl_x509_check_ip($certificate, $host) : openssl_x509_check_host($certificate, $host);

        return ['expires_at' => isset($parsed['validTo_time_t']) ? (int) $parsed['validTo_time_t'] : null, 'self_signed' => ($parsed['issuer'] ?? []) === ($parsed['subject'] ?? []), 'hostname_match' => $matches];
    }

    /** @return array{status:?int,headers:array<string,string>,redirects_https:bool} */
    private function inspectHttp(Asset $asset, int $port, bool $tls, float $timeout): array
    {
        $scheme = $tls ? 'ssl' : 'tcp';
        $context = $tls ? stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true, 'SNI_enabled' => true, 'peer_name' => $asset->hostname ?: $asset->ip_address]]) : null;
        $socket = @stream_socket_client($scheme.'://'.$asset->ip_address.':'.$port, $errno, $error, min($timeout, (float) config('netaegis.scan_connect_timeout', 2)), STREAM_CLIENT_CONNECT, $context ?? stream_context_get_default());
        if (! is_resource($socket)) {
            return ['status' => null, 'headers' => [], 'redirects_https' => false];
        }
        stream_set_timeout($socket, 1);
        $host = $asset->hostname ?: $asset->ip_address;
        fwrite($socket, "HEAD / HTTP/1.0\r\nHost: {$host}\r\nConnection: close\r\n\r\n");
        $response = '';
        while (! feof($socket) && strlen($response) < 8192 && ! str_contains($response, "\r\n\r\n")) {
            $chunk = fread($socket, 1024);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $response .= $chunk;
        }
        fclose($socket);
        $lines = preg_split('/\r?\n/', $response) ?: [];
        preg_match('/\s(\d{3})\s/', $lines[0] ?? '', $statusMatch);
        $headers = [];
        foreach (array_slice($lines, 1) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($name))] = trim($value);
            }
        }
        $location = strtolower($headers['location'] ?? '');

        return ['status' => isset($statusMatch[1]) ? (int) $statusMatch[1] : null, 'headers' => $headers, 'redirects_https' => isset($statusMatch[1]) && in_array((int) $statusMatch[1], [301, 302, 307, 308], true) && str_starts_with($location, 'https://')];
    }

    private function serviceName(int $port): ?string
    {
        return [21 => 'ftp', 22 => 'ssh', 23 => 'telnet', 25 => 'smtp', 53 => 'dns', 80 => 'http', 110 => 'pop3', 143 => 'imap', 443 => 'https', 445 => 'smb', 3306 => 'mysql', 5432 => 'postgresql', 3389 => 'rdp', 5900 => 'vnc'][$port] ?? null;
    }
}
