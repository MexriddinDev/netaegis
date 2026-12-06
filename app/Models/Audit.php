<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AuditStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Audit extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'completed_at' => 'datetime', 'final_score' => 'integer', 'status' => AuditStatus::class];
    }

    public function lead()
    {
        return $this->belongsTo(User::class, 'lead_id');
    }

    public function assets()
    {
        return $this->belongsToMany(Asset::class, 'audit_asset');
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function controls()
    {
        return $this->belongsToMany(Control::class, 'audit_controls')->withPivot(['id', 'status', 'note', 'checked_by', 'checked_at', 'finding_id'])->withTimestamps();
    }
}
