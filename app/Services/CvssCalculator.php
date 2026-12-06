<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class CvssCalculator
{
    public function calculate(string $vector): float
    {
        if (! preg_match('/^CVSS:3\.1\/(AV:[NALP])\/(AC:[LH])\/(PR:[NLH])\/(UI:[NR])\/(S:[UC])\/(C:[HLN])\/(I:[HLN])\/(A:[HLN])$/', $vector, $matches)) {
            throw new InvalidArgumentException('CVSS 3.1 vektori noto‘g‘ri.');
        }
        preg_match_all('/([A-Z]{1,2}):([A-Z])/', $vector, $pairs, PREG_SET_ORDER);
        $v = [];
        foreach ($pairs as [, $k, $value]) {
            $v[$k] = $value;
        }
        $weights = ['AV' => ['N' => .85, 'A' => .62, 'L' => .55, 'P' => .20], 'AC' => ['L' => .77, 'H' => .44], 'UI' => ['N' => .85, 'R' => .62], 'C' => ['H' => .56, 'L' => .22, 'N' => 0], 'I' => ['H' => .56, 'L' => .22, 'N' => 0], 'A' => ['H' => .56, 'L' => .22, 'N' => 0]];
        $pr = $v['S'] === 'U' ? ['N' => .85, 'L' => .62, 'H' => .27] : ['N' => .85, 'L' => .68, 'H' => .50];
        $iss = 1 - (1 - $weights['C'][$v['C']]) * (1 - $weights['I'][$v['I']]) * (1 - $weights['A'][$v['A']]);
        $impact = $v['S'] === 'U' ? 6.42 * $iss : 7.52 * ($iss - .029) - 3.25 * ($iss - .02) ** 15;
        if ($impact <= 0) {
            return 0.0;
        }
        $exploit = 8.22 * $weights['AV'][$v['AV']] * $weights['AC'][$v['AC']] * $pr[$v['PR']] * $weights['UI'][$v['UI']];
        $base = $v['S'] === 'U' ? min($impact + $exploit, 10) : min(1.08 * ($impact + $exploit), 10);
        $i = (int) round($base * 100000);

        return $i % 10000 === 0 ? $i / 100000 : (floor($i / 10000) + 1) / 10;
    }

    public function severity(float $score): string
    {
        return match (true) {
            $score <= 0 => 'info', $score < 4 => 'low', $score < 7 => 'medium', $score < 9 => 'high', default => 'critical'
        };
    }
}
