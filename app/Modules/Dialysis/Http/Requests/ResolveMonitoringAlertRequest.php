<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveMonitoringAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('resolve', $this->route('alert')) ?? false;
    }

    public function rules(): array
    {
        return ['action_taken' => [$this->route('alert')?->is_critical ? 'required' : 'nullable', 'string', 'max:2000']];
    }
}
