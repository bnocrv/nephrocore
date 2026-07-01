<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\ExamCategory;
use App\Modules\Clinical\Enums\ExamItemStatus;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ExamRequestItem extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'exam_request_id', 'exam_catalog_item_id', 'exam_name', 'exam_code', 'category', 'sample_type', 'status', 'priority', 'result_value', 'result_unit', 'reference_range', 'result_text', 'is_abnormal', 'is_critical', 'critical_reason', 'collected_at', 'resulted_at', 'reviewed_at', 'reviewed_by', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'display_priority', 'display_category', 'result_summary', 'is_critical_flag'];

    protected function casts(): array
    {
        return ['is_abnormal' => 'boolean', 'is_critical' => 'boolean', 'collected_at' => 'datetime', 'resulted_at' => 'datetime', 'reviewed_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $item) => $item->uuid ??= (string) Str::uuid());
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ExamItemStatus::Pending->value);
    }

    public function scopeResulted(Builder $query): Builder
    {
        return $query->whereIn('status', [ExamItemStatus::Resulted->value, ExamItemStatus::Reviewed->value]);
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('is_critical', true);
    }

    public function scopeAbnormal(Builder $query): Builder
    {
        return $query->where('is_abnormal', true);
    }

    public function scopeReviewed(Builder $query): Builder
    {
        return $query->where('status', ExamItemStatus::Reviewed->value);
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $q, int $unitId) => $q->where('unit_id', $unitId));
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('resulted_at')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function examRequest(): BelongsTo
    {
        return $this->belongsTo(ExamRequest::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(ExamCatalogItem::class, 'exam_catalog_item_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ExamResultAttachment::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => ExamItemStatus::tryFrom((string) $this->status)?->label() ?? 'Pendente');
    }

    public function displayPriority(): Attribute
    {
        return Attribute::get(fn () => ExamRequestPriority::tryFrom((string) $this->priority)?->label() ?? null);
    }

    public function displayCategory(): Attribute
    {
        return Attribute::get(fn () => ExamCategory::tryFrom((string) $this->category)?->label() ?? null);
    }

    public function resultSummary(): Attribute
    {
        return Attribute::get(fn () => trim(implode(' ', array_filter([$this->result_value, $this->result_unit]))) ?: ($this->result_text ? str($this->result_text)->limit(80)->toString() : 'Sem resultado'));
    }

    public function isCriticalFlag(): Attribute
    {
        return Attribute::get(fn () => (bool) $this->is_critical);
    }
}
