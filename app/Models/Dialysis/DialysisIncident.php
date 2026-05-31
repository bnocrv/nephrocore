<?php

namespace App\Models\Dialysis;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisIncident extends Model
{
    protected $fillable = ['dialysis_session_id', 'reported_by', 'occurred_at', 'severity', 'description', 'action_taken'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
