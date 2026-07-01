<?php

namespace App\Modules\ClinicalProtocols\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolExecutionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ClinicalProtocolExecution extends Model
{
    use BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'protocol_id', 'patient_id', 'session_id', 'triggered_at', 'status',
        'execution_result', 'recommendation', 'evidence', 'approved_by', 'approved_at', 'justification',
    ];

    protected $appends = ['display_status'];

    protected static function booted(): void
    {
        static::creating(fn (self $execution) => $execution->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'triggered_at' => 'datetime',
            'approved_at' => 'datetime',
            'execution_result' => 'array',
            'evidence' => 'array',
        ];
    }

    public function protocol(): BelongsTo
    {
        return $this->belongsTo(ClinicalProtocol::class, 'protocol_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'session_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ClinicalProtocolTask::class, 'execution_id');
    }

    protected function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => ClinicalProtocolExecutionStatus::tryFrom((string) $this->status)?->label() ?? 'Execução');
    }
}
