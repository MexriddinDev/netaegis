<?php

use App\Models\Asset;
use App\Models\Finding;
use App\Services\SecurityScore;
use Illuminate\Database\Eloquent\Collection;

function scoreAsset(int $criticality = 3, bool $active = true, ?string $resolvedAt = null): Asset
{
    $asset = new Asset(['criticality' => $criticality, 'status' => $active ? 'active' : 'inactive']);
    $asset->setRelation('pivot', (object) ['resolved_at' => $resolvedAt]);

    return $asset;
}

function scoreFinding(string $severity, array $assets = [], string $status = 'new'): Finding
{
    $finding = new Finding(['severity' => $severity, 'status' => $status]);
    $finding->setRelation('assets', new Collection($assets));

    return $finding;
}

it('calculates documented security score examples', function (int $assetCount, string $severity, int $findingCount, int $criticality, int $expected): void {
    $assets = collect(range(1, $assetCount))->map(fn () => scoreAsset())->all();
    $findings = $findingCount ? collect(range(1, $findingCount))->map(fn () => scoreFinding($severity, [scoreAsset($criticality)]))->all() : [];
    expect(app(SecurityScore::class)->calculate($assets, $findings))->toBe($expected);
})->with([
    [10, 'critical', 1, 5, 84], [10, 'critical', 5, 5, 20], [20, 'high', 2, 3, 93], [10, 'low', 0, 3, 100],
]);

it('ignores resolved finding assets and inactive assets in the denominator', function (): void {
    $assets = [scoreAsset(), scoreAsset(3, false)];
    $finding = scoreFinding('critical', [scoreAsset(5, true, now()->toDateTimeString())]);
    expect(app(SecurityScore::class)->calculate($assets, [$finding]))->toBe(100);
});

it('maps score to a grade', function (): void {
    $score = app(SecurityScore::class);
    expect($score->grade(100))->toBe('A')->and($score->grade(80))->toBe('B')->and($score->grade(70))->toBe('C')->and($score->grade(50))->toBe('D')->and($score->grade(20))->toBe('F');
});
