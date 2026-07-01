<?php

namespace App\Modules\Sus\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Sus\Enums\SusBpaStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SusBpa extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'competency_id', 'bpa_number', 'status', 'generated_at', 'exported_at', 'exported_by', 'metadata'];

    protected function casts(): array
    {
        return ['status' => SusBpaStatus::class, 'generated_at' => 'datetime', 'exported_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(SusCompetency::class, 'competency_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SusBpaItem::class, 'bpa_id');
    }

    public function exportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exported_by');
    }
}
