<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\ExamAttachmentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ExamResultAttachment extends Model
{
    use BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'exam_request_id', 'exam_request_item_id', 'original_name', 'stored_name', 'disk', 'path', 'mime_type', 'extension', 'size_bytes', 'checksum', 'attachment_type', 'description', 'uploaded_by', 'uploaded_at', 'metadata'];

    protected $appends = ['file_size_human', 'display_type'];

    protected function casts(): array
    {
        return ['uploaded_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $attachment) => $attachment->uuid ??= (string) Str::uuid());
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $q, int $unitId) => $q->where('unit_id', $unitId));
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('uploaded_at')->orderByDesc('id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function examRequest(): BelongsTo
    {
        return $this->belongsTo(ExamRequest::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ExamRequestItem::class, 'exam_request_item_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function fileSizeHuman(): Attribute
    {
        return Attribute::get(fn () => $this->size_bytes >= 1048576 ? round($this->size_bytes / 1048576, 1).' MB' : round($this->size_bytes / 1024, 1).' KB');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn () => ExamAttachmentType::tryFrom((string) $this->attachment_type)?->label() ?? 'Documento');
    }
}
