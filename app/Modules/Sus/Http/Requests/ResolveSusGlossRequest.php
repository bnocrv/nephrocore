<?php

namespace App\Modules\Sus\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveSusGlossRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('sus_glosses.resolve') ?? false;
    }

    public function rules(): array
    {
        return ['resolution' => ['required', 'string', 'min:3', 'max:2000']];
    }
}
