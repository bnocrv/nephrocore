<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelHemodialysisSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cancel', $this->route('session')) ?? false;
    }

    public function rules(): array
    {
        return ['cancellation_reason' => ['required', 'string', 'max:500']];
    }
}
