<?php

declare(strict_types=1);

namespace App\Services\Scanner\Import;

use Illuminate\Validation\ValidationException;

final class CsvFindingImporter
{
    private const REQUIRED = ['host', 'port', 'name', 'severity', 'description', 'solution', 'cve'];

    /** @return array{headers:list<string>,preview:list<list<string>>} */
    public function inspect(string $csv): array
    {
        if (strlen($csv) > 10 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => 'CSV fayli 10 MB dan katta bo‘lmasligi kerak.']);
        }
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);
        $headers = fgetcsv($stream);
        if (! $headers) {
            fclose($stream);
            throw ValidationException::withMessages(['file' => 'CSV sarlavhalari topilmadi.']);
        }
        $preview = [];
        while (count($preview) < 5 && ($row = fgetcsv($stream)) !== false) {
            $preview[] = array_map(static fn ($value): string => mb_substr((string) $value, 0, 200), $row);
        }
        fclose($stream);

        return ['headers' => array_map(static fn ($value): string => trim((string) $value), $headers), 'preview' => $preview];
    }

    /** @return list<array{host:string,port:?int,title:string,severity:string,description:string,recommendation:string,cve_ids:list<string>}> */
    public function parse(string $csv, array $mapping = []): array
    {
        if (strlen($csv) > 10 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => 'CSV fayli 10 MB dan katta bo‘lmasligi kerak.']);
        }
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);
        $headers = fgetcsv($stream);
        if (! $headers) {
            throw ValidationException::withMessages(['file' => 'CSV sarlavhalari topilmadi.']);
        }
        $normalized = array_map(fn ($header) => mb_strtolower(trim((string) $header)), $headers);
        $columns = [];
        foreach (self::REQUIRED as $field) {
            $candidate = $mapping[$field] ?? $field;
            $index = array_search(mb_strtolower((string) $candidate), $normalized, true);
            if ($index === false) {
                throw ValidationException::withMessages(['file' => "CSV ustuni topilmadi: $candidate"]);
            }
            $columns[$field] = $index;
        }
        $rows = [];
        while (($values = fgetcsv($stream)) !== false) {
            if (count($values) === 1 && trim((string) $values[0]) === '') {
                continue;
            }
            $severity = mb_strtolower(trim((string) ($values[$columns['severity']] ?? '')));
            $severity = match ($severity) {
                'critical','high','medium','low','info' => $severity, '4','critical severity' => 'critical','3','high severity' => 'high','2','medium severity' => 'medium','1','low severity' => 'low','0','none' => 'info', default => null
            };
            $host = trim((string) ($values[$columns['host']] ?? ''));
            if (! $host || ! $severity) {
                continue;
            }
            $portValue = trim((string) ($values[$columns['port']] ?? ''));
            $rows[] = [
                'host' => $host, 'port' => ctype_digit($portValue) ? (int) $portValue : null,
                'title' => trim((string) ($values[$columns['name']] ?? '')), 'severity' => $severity,
                'description' => trim((string) ($values[$columns['description']] ?? '')),
                'recommendation' => trim((string) ($values[$columns['solution']] ?? '')),
                'cve_ids' => array_values(array_filter(preg_split('/[,;\s]+/', trim((string) ($values[$columns['cve']] ?? ''))) ?: [])),
            ];
        }
        fclose($stream);

        return $rows;
    }
}
