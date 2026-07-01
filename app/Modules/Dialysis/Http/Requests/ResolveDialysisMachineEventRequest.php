<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveDialysisMachineEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('resolve', $this->route('event')) ?? false;
    }

    public function rules(): array
    {
        return ['resolution_notes' => ['nullable', 'string', 'max:2000']];
    }
}
