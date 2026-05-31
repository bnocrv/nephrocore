<?php

namespace App\Modules\Dialysis\Http\Requests;

class CreateDialysisPrescriptionVersionRequest extends StoreDialysisPrescriptionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('version', $this->route('prescription')) ?? false;
    }
}
