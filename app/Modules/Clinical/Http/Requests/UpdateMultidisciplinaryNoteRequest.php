<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdateMultidisciplinaryNoteRequest extends StoreMultidisciplinaryNoteRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('multidisciplinary_notes.update') ?? false;
    }
}
