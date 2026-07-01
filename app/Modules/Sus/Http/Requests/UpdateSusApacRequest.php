<?php

namespace App\Modules\Sus\Http\Requests;

class UpdateSusApacRequest extends StoreSusApacRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('sus_apacs.update') ?? false;
    }

    public function rules(): array
    {
        return collect(parent::rules())->map(fn ($rules) => array_merge(['sometimes'], array_diff($rules, ['required'])))->all();
    }
}
