<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Segment extends Model
{
    protected $guarded = ['id'];

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}
