<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Enums\NotificationCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('notifications.preferences.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'preferences' => ['required', 'array'],
            'preferences.*.category' => ['nullable', Rule::in(array_column(NotificationCategory::cases(), 'value'))],
            'preferences.*.enabled' => ['nullable', 'boolean'],
            'preferences.*.database_enabled' => ['nullable', 'boolean'],
            'preferences.*.email_enabled' => ['nullable', 'boolean'],
            'preferences.*.toast_enabled' => ['nullable', 'boolean'],
        ];
    }
}
