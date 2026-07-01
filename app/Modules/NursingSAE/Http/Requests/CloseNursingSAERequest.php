<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CloseNursingSAERequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}
