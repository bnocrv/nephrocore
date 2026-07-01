<?php

namespace App\Modules\Sus\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Sus\Enums\SusCompetencyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SusCompetency extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'month', 'year', 'reference', 'status', 'opened_at', 'closed_at', 'closed_by', 'metadata'];

    protected function casts(): array
    {
        return ['status' => SusCompetencyStatus::class, 'opened_at' => 'datetime', 'closed_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $m): void {
            $m->uuid ??= (string) Str::uuid();
            $m->reference ??= sprintf('%04d-%02d', $m->year, $m->month);
        });
    }

    public function apacs(): HasMany
    {
        return $this->hasMany(SusApac::class, 'competency_id');
    }

    public function bpas(): HasMany
    {
        return $this->hasMany(SusBpa::class, 'competency_id');
    }

    public function billings(): HasMany
    {
        return $this->hasMany(SusBilling::class, 'competency_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isOpen(): bool
    {
        return $this->status === SusCompetencyStatus::Open;
    }
}
