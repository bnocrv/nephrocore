<?php

namespace App\Modules\Clinical\Http\Requests;

class CorrectMultidisciplinaryNoteRequest extends StoreMultidisciplinaryNoteRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('multidisciplinary_notes.correct') ?? false;
    }

    public function rules(): array
    {
        return parent::rules() + [
            'correction_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
