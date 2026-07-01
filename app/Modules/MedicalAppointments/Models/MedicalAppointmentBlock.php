<?php

namespace App\Modules\MedicalAppointments\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentBlockType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MedicalAppointmentBlock extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'professional_user_id', 'professional_id', 'title', 'reason', 'starts_at', 'ends_at', 'block_type', 'active', 'created_by', 'updated_by'];

    protected $appends = ['display_type'];

    protected static function booted(): void
    {
        static::creating(fn (self $block) => $block->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professional_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => MedicalAppointmentBlockType::tryFrom((string) $this->block_type)?->label() ?? 'Bloqueio');
    }
}
