<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tags' => 'array', 'scan_authorized' => 'boolean', 'authorized_at' => 'datetime', 'last_scanned_at' => 'datetime', 'criticality' => 'integer'];
    }

    public function segment()
    {
        return $this->belongsTo(Segment::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function findings()
    {
        return $this->belongsToMany(Finding::class, 'finding_asset')->withPivot(['port', 'evidence', 'detected_at', 'resolved_at']);
    }

    public function services()
    {
        return $this->hasMany(AssetService::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
