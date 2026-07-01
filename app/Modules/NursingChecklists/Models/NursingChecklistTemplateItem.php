<?php

namespace App\Modules\NursingChecklists\Models;

use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class NursingChecklistTemplateItem extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'template_id', 'label', 'description', 'item_type', 'required', 'expected_value', 'blocks_completion', 'generates_alert', 'sort_order', 'metadata'];

    protected $appends = ['display_type'];

    protected static function booted(): void
    {
        static::creating(fn (self $item) => $item->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['required' => 'boolean', 'blocks_completion' => 'boolean', 'generates_alert' => 'boolean', 'metadata' => 'array'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(NursingChecklistTemplate::class, 'template_id');
    }

    public function runItems(): HasMany
    {
        return $this->hasMany(NursingChecklistRunItem::class, 'template_item_id');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => NursingChecklistItemType::tryFrom((string) $this->item_type)?->label() ?? 'Item');
    }
}
