<?php

namespace App\Modules\Administration\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateUnitRequest extends StoreUnitRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('units.update') ?? false;
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['code'] = ['required', 'string', 'max:50', Rule::unique('units', 'code')->where('clinic_id', $this->input('clinic_id'))->ignore($this->route('unit'))];

        return $rules;
    }
}
