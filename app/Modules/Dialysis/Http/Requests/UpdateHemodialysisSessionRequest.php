<?php

namespace App\Modules\Dialysis\Http\Requests;

class UpdateHemodialysisSessionRequest extends StoreHemodialysisSessionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('session')) ?? false;
    }
}
