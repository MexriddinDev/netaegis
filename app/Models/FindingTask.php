<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FindingTask extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_done' => 'boolean'];
    }

    public function finding()
    {
        return $this->belongsTo(Finding::class);
    }
}
