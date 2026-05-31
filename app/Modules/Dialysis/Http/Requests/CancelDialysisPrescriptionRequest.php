<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelDialysisPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cancel', $this->route('prescription')) ?? false;
    }

    public function rules(): array
    {
        return ['cancellation_reason' => ['required', 'string', 'max:500']];
    }
}
