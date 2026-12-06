<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Finding extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['cve_ids' => 'array', 'cvss_score' => 'decimal:1', 'due_date' => 'date', 'confirmed_at' => 'datetime', 'closed_at' => 'datetime', 'reopened_count' => 'integer'];
    }

    public function assets()
    {
        return $this->belongsToMany(Asset::class, 'finding_asset')->withPivot(['port', 'evidence', 'detected_at', 'resolved_at']);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function comments()
    {
        return $this->hasMany(FindingComment::class);
    }

    public function tasks()
    {
        return $this->hasMany(FindingTask::class)->orderBy('position');
    }

    public function riskAcceptances()
    {
        return $this->hasMany(RiskAcceptance::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
