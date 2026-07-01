<?php

namespace App\Modules\Scheduling\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingSuggestionStatus;
use App\Modules\Scheduling\Enums\SchedulingSuggestionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SchedulingSuggestion extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'suggestion_type', 'context_type', 'patient_id', 'professional_id', 'room_id', 'station_id', 'machine_id', 'suggested_start_at', 'suggested_end_at', 'score', 'reason', 'status', 'metadata', 'created_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $suggestion) => $suggestion->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'suggested_start_at' => 'datetime',
            'suggested_end_at' => 'datetime',
            'metadata' => 'array',
            'score' => 'integer',
            'suggestion_type' => SchedulingSuggestionType::class,
            'context_type' => SchedulingContextType::class,
            'status' => SchedulingSuggestionStatus::class,
        ];
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', SchedulingSuggestionStatus::Generated->value);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'professional_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(DialysisRoom::class, 'room_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(DialysisStation::class, 'station_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class, 'machine_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
