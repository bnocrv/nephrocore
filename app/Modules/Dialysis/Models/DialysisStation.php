<?php

namespace App\Modules\Dialysis\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DialysisStation extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'sector_id', 'room_id', 'name', 'code', 'station_number', 'description', 'station_type', 'position_x', 'position_y', 'row_label', 'column_label', 'status', 'active', 'available', 'isolation_capable', 'emergency_capable', 'has_oxygen', 'has_vacuum', 'has_water_point', 'has_power_backup', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'display_type', 'location_label', 'resource_summary'];

    protected static function booted(): void
    {
        static::creating(fn (self $station) => $station->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'station_number' => 'integer',
            'position_x' => 'decimal:2',
            'position_y' => 'decimal:2',
            'active' => 'boolean',
            'available' => 'boolean',
            'isolation_capable' => 'boolean',
            'emergency_capable' => 'boolean',
            'has_oxygen' => 'boolean',
            'has_vacuum' => 'boolean',
            'has_water_point' => 'boolean',
            'has_power_backup' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(DialysisSector::class, 'sector_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(DialysisRoom::class, 'room_id');
    }

    public function machine(): HasOne
    {
        return $this->hasOne(DialysisMachine::class, 'station_id')->where('active', true)->latestOfMany();
    }

    public function machines(): HasMany
    {
        return $this->hasMany(DialysisMachine::class, 'station_id');
    }

    public function hemodialysisSessions(): HasMany
    {
        return $this->hasMany(HemodialysisSession::class, 'station_id');
    }

    public function scheduleOccurrences(): HasMany
    {
        return $this->hasMany(HemodialysisScheduleOccurrence::class, 'station_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('available', true)->where('status', DialysisStationStatus::Available->value)->where('active', true);
    }

    public function scopeOperational(Builder $query): Builder
    {
        return $query->whereNotIn('status', [DialysisStationStatus::Maintenance->value, DialysisStationStatus::Blocked->value, DialysisStationStatus::Inactive->value])->where('active', true);
    }

    public function scopeByRoom(Builder $query, int $roomId): Builder
    {
        return $query->where('room_id', $roomId);
    }

    public function scopeBySector(Builder $query, int $sectorId): Builder
    {
        return $query->where('sector_id', $sectorId);
    }

    public function scopeIsolationCapable(Builder $query): Builder
    {
        return $query->where('isolation_capable', true);
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => DialysisStationStatus::tryFrom((string) $this->status)?->label() ?? 'Disponível');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => DialysisStationType::tryFrom((string) $this->station_type)?->label() ?? 'Poltrona');
    }

    public function locationLabel(): Attribute
    {
        return Attribute::get(fn (): string => trim(($this->room?->name ? $this->room->name.' · ' : '').($this->row_label ? 'Fileira '.$this->row_label.' · ' : '').'Posição '.$this->station_number));
    }

    public function resourceSummary(): Attribute
    {
        return Attribute::get(function (): string {
            $items = [];
            if ($this->has_water_point) {
                $items[] = 'água';
            }
            if ($this->has_oxygen) {
                $items[] = 'O2';
            }
            if ($this->has_vacuum) {
                $items[] = 'vácuo';
            }
            if ($this->has_power_backup) {
                $items[] = 'backup';
            }
            if ($this->isolation_capable) {
                $items[] = 'isolamento';
            }
            if ($this->emergency_capable) {
                $items[] = 'emergência';
            }

            return $items ? implode(', ', $items) : 'sem recursos especiais';
        });
    }
}
