<?php

namespace App\Modules\Compliance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelDigitalSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('digital_signatures.cancel') ?? false;
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:1000']];
    }
}
