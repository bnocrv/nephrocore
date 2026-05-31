<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FinalizeDialysisPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('finalize', $this->route('prescription')) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
