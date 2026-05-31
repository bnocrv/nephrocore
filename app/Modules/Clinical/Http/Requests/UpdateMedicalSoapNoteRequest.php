<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdateMedicalSoapNoteRequest extends StoreMedicalSoapNoteRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('soap_notes.update') ?? false;
    }
}
