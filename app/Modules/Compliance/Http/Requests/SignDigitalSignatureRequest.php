<?php

namespace App\Modules\Compliance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SignDigitalSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('digital_signatures.sign') ?? false;
    }

    public function rules(): array
    {
        return ['signer_document' => ['nullable', 'string', 'max:40'], 'signer_professional_license' => ['nullable', 'string', 'max:80'], 'certificate_subject' => ['nullable', 'string', 'max:255'], 'certificate_issuer' => ['nullable', 'string', 'max:255'], 'certificate_serial' => ['nullable', 'string', 'max:255']];
    }
}
