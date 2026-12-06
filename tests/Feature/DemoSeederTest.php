<?php

use App\Models\Asset;
use App\Models\Audit;
use App\Models\Control;
use App\Models\Finding;
use App\Models\Scan;
use App\Models\Segment;
use App\Models\User;
use App\Services\SecurityScore;
use Database\Seeders\DatabaseSeeder;

it('builds the complete demo inventory, controls, audits, scans and findings', function (): void {
    $this->seed(DatabaseSeeder::class);
    expect(User::count())->toBe(5)
        ->and(Segment::count())->toBe(7)
        ->and(Asset::count())->toBe(26)
        ->and(Control::count())->toBe(46)
        ->and(Audit::count())->toBe(3)
        ->and(Scan::count())->toBe(3)
        ->and(Finding::count())->toBe(37);
    expect(app(SecurityScore::class)->calculate())->toBeBetween(55, 75);
});
