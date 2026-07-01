<?php

namespace App\Modules\NursingChecklists\Models;

use App\Models\User;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NursingChecklistRunItem extends Model
{
    use Auditable;

    protected $fillable = ['uuid', 'checklist_run_id', 'template_item_id', 'value', 'checked', 'status', 'notes', 'completed_at', 'completed_by', 'metadata'];

    protected $appends = ['display_status', 'is_critical_failure', 'is_required_pending'];

    protected static function booted(): void
    {
        static::creating(fn (self $item) => $item->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['checked' => 'boolean', 'completed_at' => 'datetime', 'metadata' => 'array'];
    }

    public function checklistRun(): BelongsTo
    {
        return $this->belongsTo(NursingChecklistRun::class, 'checklist_run_id');
    }

    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(NursingChecklistTemplateItem::class, 'template_item_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => NursingChecklistItemStatus::tryFrom((string) $this->status)?->label() ?? 'Item');
    }

    public function isCriticalFailure(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status === NursingChecklistItemStatus::Failed->value && (bool) $this->templateItem?->blocks_completion);
    }

    public function isRequiredPending(): Attribute
    {
        return Attribute::get(fn (): bool => (bool) $this->templateItem?->required && $this->status === NursingChecklistItemStatus::Pending->value);
    }
}
