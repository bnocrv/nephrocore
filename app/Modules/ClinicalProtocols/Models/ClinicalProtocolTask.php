<?php

namespace App\Modules\ClinicalProtocols\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolTaskStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ClinicalProtocolTask extends Model
{
    use BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'execution_id', 'task_type', 'title', 'description', 'assigned_to', 'due_date', 'status'];

    protected $appends = ['display_status'];

    protected static function booted(): void
    {
        static::creating(fn (self $task) => $task->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(ClinicalProtocolExecution::class, 'execution_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    protected function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => ClinicalProtocolTaskStatus::tryFrom((string) $this->status)?->label() ?? 'Tarefa');
    }
}
