<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\TimelineEventCategory;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Clinical\Enums\TimelineEventType;
use App\Modules\Clinical\Enums\TimelineEventVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientTimelineEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_timeline.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', Rule::enum(TimelineEventType::class)],
            'category' => ['required', Rule::enum(TimelineEventCategory::class)],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:8000'],
            'severity' => ['nullable', Rule::enum(TimelineEventSeverity::class)],
            'visibility' => ['required', Rule::enum(TimelineEventVisibility::class)],
            'is_important' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'event_occurred_at' => ['nullable', 'date'],
        ];
    }
}
