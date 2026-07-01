<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DismissMonitoringAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('dismiss', $this->route('alert')) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
