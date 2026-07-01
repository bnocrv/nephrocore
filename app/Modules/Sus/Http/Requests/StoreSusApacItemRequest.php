<?php

namespace App\Modules\Sus\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSusApacItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('sus_apacs.update') ?? false;
    }

    public function rules(): array
    {
        return ['hemodialysis_session_id' => ['required', 'exists:hemodialysis_sessions,id'], 'amount' => ['nullable', 'numeric', 'min:0']];
    }
}
