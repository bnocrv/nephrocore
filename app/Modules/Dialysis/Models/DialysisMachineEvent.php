<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\DialysisMachineEventSeverity;
use App\Modules\Dialysis\Enums\DialysisMachineEventStatus;
use App\Modules\Dialysis\Enums\DialysisMachineEventType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DialysisMachineEvent extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'machine_id', 'event_type', 'severity', 'title', 'description', 'occurred_at', 'performed_by', 'vendor_name', 'service_order_number', 'cost', 'next_due_at', 'status', 'resolved_at', 'resolution_notes', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_type', 'display_status', 'display_severity'];

    protected static function booted(): void
    {
        static::creating(fn (self $event) => $event->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'next_due_at' => 'datetime', 'resolved_at' => 'datetime', 'cost' => 'decimal:2', 'metadata' => 'array'];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class, 'machine_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => DialysisMachineEventType::tryFrom((string) $this->event_type)?->label() ?? 'Evento');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => DialysisMachineEventStatus::tryFrom((string) $this->status)?->label() ?? 'Aberto');
    }

    public function displaySeverity(): Attribute
    {
        return Attribute::get(fn (): string => DialysisMachineEventSeverity::tryFrom((string) $this->severity)?->label() ?? 'Informativo');
    }
}
