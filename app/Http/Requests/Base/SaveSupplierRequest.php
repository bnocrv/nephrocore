<?php

namespace App\Http\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('base_registries.manage') ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('supplier');
        $id = is_object($id) ? $id->id : $id;

        return [
            'name' => ['required', 'string', 'max:180'],
            'tax_id' => ['nullable', 'string', 'max:18', Rule::unique('suppliers', 'tax_id')->ignore($id)],
            'contact_name' => ['nullable', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
