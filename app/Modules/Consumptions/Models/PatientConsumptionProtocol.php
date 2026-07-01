<?php

namespace App\Modules\Consumptions\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Consumptions\Enums\PatientConsumptionProtocolType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientConsumptionProtocol extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'name', 'code', 'protocol_type', 'active', 'description', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'metadata' => 'array', 'protocol_type' => PatientConsumptionProtocolType::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function items(): HasMany
    {
        return $this->hasMany(PatientConsumptionProtocolItem::class, 'protocol_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
}
