<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PatientDocumentVersion extends Model
{
    protected $fillable = [
        'uuid', 'patient_document_id', 'version_number', 'original_name', 'stored_name',
        'disk', 'path', 'mime_type', 'extension', 'size_bytes', 'checksum',
        'uploaded_by', 'uploaded_at', 'notes', 'metadata',
    ];

    protected $appends = ['file_size_human'];

    protected static function booted(): void
    {
        static::creating(fn (self $version) => $version->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PatientDocument::class, 'patient_document_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function fileSizeHuman(): Attribute
    {
        return Attribute::get(function (): string {
            $bytes = (int) $this->size_bytes;
            if ($bytes >= 1048576) {
                return number_format($bytes / 1048576, 2, ',', '.').' MB';
            }

            return number_format(max(1, $bytes) / 1024, 1, ',', '.').' KB';
        });
    }
}
