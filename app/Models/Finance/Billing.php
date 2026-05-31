<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Billing extends Model
{
    use SoftDeletes;

    protected $fillable = ['billing_guide_id', 'procedure_id', 'description', 'amount', 'competence_date', 'status'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'competence_date' => 'date'];
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(BillingGuide::class, 'billing_guide_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function denials(): HasMany
    {
        return $this->hasMany(Denial::class);
    }
}
