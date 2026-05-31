<?php

namespace App\Models\Dialysis;

use App\Models\Base\Patient;
use App\Models\Base\Room;
use App\Models\Base\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DialysisSchedule extends Model
{
    use SoftDeletes;

    protected $fillable = ['patient_id', 'unit_id', 'room_id', 'scheduled_start_at', 'scheduled_end_at', 'status'];

    protected function casts(): array
    {
        return [
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
        ];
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
}
