<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskAcceptance extends Model
{
    protected $guarded = ['id'];

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function casts(): array
    {
        return ['expires_at' => 'date', 'decided_at' => 'datetime'];
    }

    public function finding()
    {
        return $this->belongsTo(Finding::class);
    }
}
