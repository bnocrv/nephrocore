<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Denial extends Model
{
    protected $fillable = ['billing_id', 'reason', 'amount', 'denied_at', 'appeal_notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'denied_at' => 'date'];
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }
}
