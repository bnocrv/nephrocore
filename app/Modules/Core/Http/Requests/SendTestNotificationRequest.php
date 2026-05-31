<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Enums\NotificationCategory;
use App\Modules\Core\Enums\NotificationSeverity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendTestNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('notifications.send') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:500'],
            'category' => ['required', Rule::in(array_column(NotificationCategory::cases(), 'value'))],
            'severity' => ['required', Rule::in(array_column(NotificationSeverity::cases(), 'value'))],
            'mail' => ['nullable', 'boolean'],
        ];
    }
}
