<?php

namespace App\Modules\Compliance\Http\Requests;

use App\Modules\Compliance\Enums\DigitalSignatureType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrepareDigitalSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('digital_signatures.prepare') ?? false;
    }

    public function rules(): array
    {
        return ['signable_type' => ['required', 'string', 'max:120'], 'signable_id' => ['required', 'integer'], 'signature_type' => ['required', Rule::enum(DigitalSignatureType::class)], 'title' => ['nullable', 'string', 'max:180'], 'description' => ['nullable', 'string'], 'signer_id' => ['nullable', 'exists:users,id'], 'expires_at' => ['nullable', 'date', 'after:now']];
    }
}
