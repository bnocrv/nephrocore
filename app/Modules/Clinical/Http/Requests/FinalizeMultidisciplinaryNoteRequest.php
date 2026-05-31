<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FinalizeMultidisciplinaryNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('multidisciplinary_notes.finalize') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
