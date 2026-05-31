<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FinalizeMedicalSoapNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('soap_notes.finalize') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
