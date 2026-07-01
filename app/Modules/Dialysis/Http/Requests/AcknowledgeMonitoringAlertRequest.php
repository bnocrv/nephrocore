<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcknowledgeMonitoringAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('acknowledge', $this->route('alert')) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
