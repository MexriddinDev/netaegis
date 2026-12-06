<?php

use App\Services\CvssCalculator;

it('calculates CVSS 3.1 examples and severity bands', function (string $vector, float $expected): void {
    expect(app(CvssCalculator::class)->calculate($vector))->toBe($expected);
})->with([
    ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H', 9.8],
    ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:N', 9.1],
    ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:N', 0.0],
    ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:C/C:H/I:H/A:H', 10.0],
]);

it('rejects malformed CVSS vectors', function (): void {
    app(CvssCalculator::class)->calculate('CVSS:3.1/AV:N/AC:L');
})->throws(InvalidArgumentException::class);
