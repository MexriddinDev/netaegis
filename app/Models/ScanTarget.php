<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScanTarget extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['result' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function scan()
    {
        return $this->belongsTo(Scan::class);
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }
}
