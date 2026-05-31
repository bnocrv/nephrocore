<?php

namespace App\Models\Dialysis;

use App\Models\Base\Employee;
use App\Models\Base\Equipment;
use App\Models\Base\Patient;
use App\Models\Base\Room;
use App\Models\Base\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DialysisSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'dialysis_schedule_id',
        'patient_id',
        'unit_id',
        'room_id',
        'equipment_id',
        'responsible_professional_id',
        'started_at',
        'finished_at',
        'pre_weight',
        'post_weight',
        'pre_blood_pressure',
        'post_blood_pressure',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'pre_weight' => 'decimal:2',
            'post_weight' => 'decimal:2',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DialysisSchedule::class, 'dialysis_schedule_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function responsibleProfessional(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'responsible_professional_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(DialysisIncident::class);
    }

    public function medications(): HasMany
    {
        return $this->hasMany(DialysisMedication::class);
    }
}
