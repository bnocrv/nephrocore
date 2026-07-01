<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DialysisMachine extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'sector_id', 'room_id', 'station_id', 'code', 'name', 'manufacturer', 'model', 'serial_number', 'asset_tag', 'manufacture_year', 'acquisition_date', 'installation_date', 'software_version', 'firmware_version', 'status', 'active', 'available', 'blocked', 'block_reason', 'last_preventive_maintenance_at', 'next_preventive_maintenance_at', 'last_corrective_maintenance_at', 'last_calibration_at', 'next_calibration_at', 'last_disinfection_at', 'supports_tdms', 'integration_identifier', 'network_address', 'communication_protocol', 'technical_notes', 'operational_notes', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_name', 'display_status', 'location_label', 'maintenance_status', 'calibration_status', 'availability_label'];

    protected static function booted(): void
    {
        static::creating(fn (self $machine) => $machine->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'manufacture_year' => 'integer',
            'acquisition_date' => 'date',
            'installation_date' => 'date',
            'active' => 'boolean',
            'available' => 'boolean',
            'blocked' => 'boolean',
            'supports_tdms' => 'boolean',
            'last_preventive_maintenance_at' => 'datetime',
            'next_preventive_maintenance_at' => 'datetime',
            'last_corrective_maintenance_at' => 'datetime',
            'last_calibration_at' => 'datetime',
            'next_calibration_at' => 'datetime',
            'last_disinfection_at' => 'datetime',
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

    public function station(): BelongsTo
    {
        return $this->belongsTo(DialysisStation::class, 'station_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DialysisMachineEvent::class, 'machine_id');
    }

    public function hemodialysisSessions(): HasMany
    {
        return $this->hasMany(HemodialysisSession::class, 'machine_id');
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

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('available', true)->where('blocked', false)->where('active', true)->where('status', DialysisMachineStatus::Available->value);
    }

    public function scopeBlocked(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->where('blocked', true)->orWhere('status', DialysisMachineStatus::Blocked->value));
    }

    public function scopeInMaintenance(Builder $query): Builder
    {
        return $query->whereIn('status', [DialysisMachineStatus::Maintenance->value, DialysisMachineStatus::Calibration->value, DialysisMachineStatus::Disinfection->value]);
    }

    public function scopeDueForMaintenance(Builder $query): Builder
    {
        return $query->whereNotNull('next_preventive_maintenance_at')->where('next_preventive_maintenance_at', '<', now());
    }

    public function scopeDueForCalibration(Builder $query): Builder
    {
        return $query->whereNotNull('next_calibration_at')->where('next_calibration_at', '<', now());
    }

    public function scopeSupportsTdms(Builder $query): Builder
    {
        return $query->where('supports_tdms', true);
    }

    public function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->name ?: "{$this->manufacturer} {$this->model} ({$this->code})");
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => DialysisMachineStatus::tryFrom((string) $this->status)?->label() ?? 'Disponível');
    }

    public function locationLabel(): Attribute
    {
        return Attribute::get(fn (): string => trim(($this->room?->name ?: 'Sem sala').($this->station ? ' · '.$this->station->code : '')));
    }

    public function maintenanceStatus(): Attribute
    {
        return Attribute::get(fn (): string => $this->next_preventive_maintenance_at && $this->next_preventive_maintenance_at->isPast() ? 'Manutenção vencida' : ($this->next_preventive_maintenance_at ? 'Próxima em '.$this->next_preventive_maintenance_at->format('d/m/Y') : 'Sem agenda'));
    }

    public function calibrationStatus(): Attribute
    {
        return Attribute::get(fn (): string => $this->next_calibration_at && $this->next_calibration_at->isPast() ? 'Calibração vencida' : ($this->next_calibration_at ? 'Próxima em '.$this->next_calibration_at->format('d/m/Y') : 'Sem agenda'));
    }

    public function availabilityLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->blocked ? 'Bloqueada' : ($this->available ? 'Disponível' : 'Indisponível'));
    }
}
