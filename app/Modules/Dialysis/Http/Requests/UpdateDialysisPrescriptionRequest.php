<?php

namespace App\Modules\Dialysis\Http\Requests;

class UpdateDialysisPrescriptionRequest extends StoreDialysisPrescriptionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('prescription')) ?? false;
    }
}
