<?php

namespace App\Modules\Dialysis\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DialysisRoom extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'sector_id', 'name', 'code', 'description', 'room_type', 'floor', 'capacity', 'status', 'active', 'sort_order', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'display_type', 'location_label'];

    protected static function booted(): void
    {
        static::creating(fn (self $room) => $room->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'capacity' => 'integer', 'metadata' => 'array'];
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(DialysisSector::class, 'sector_id');
    }

    public function stations(): HasMany
    {
        return $this->hasMany(DialysisStation::class, 'room_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeOperational(Builder $query): Builder
    {
        return $query->where('status', DialysisRoomStatus::Operational->value)->where('active', true);
    }

    public function scopeBySector(Builder $query, int $sectorId): Builder
    {
        return $query->where('sector_id', $sectorId);
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => DialysisRoomStatus::tryFrom((string) $this->status)?->label() ?? 'Operacional');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => DialysisRoomType::tryFrom((string) $this->room_type)?->label() ?? 'Hemodiálise');
    }

    public function locationLabel(): Attribute
    {
        return Attribute::get(fn (): string => trim(($this->sector?->name ? $this->sector->name.' · ' : '').($this->floor ? 'Piso '.$this->floor.' · ' : '').$this->name));
    }
}
