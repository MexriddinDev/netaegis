<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Scan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['options' => 'array', 'summary' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function targets()
    {
        return $this->hasMany(ScanTarget::class);
    }

    public function logs()
    {
        return $this->hasMany(ScanLog::class);
    }

    public function starter()
    {
        return $this->belongsTo(User::class, 'started_by');
    }
}
