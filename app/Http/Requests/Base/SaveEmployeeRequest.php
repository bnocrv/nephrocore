<?php

namespace App\Http\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('base_registries.manage') ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('employee');
        $id = is_object($id) ? $id->id : $id;

        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:120'],
            'cpf' => ['required', 'string', 'max:14', Rule::unique('employees', 'cpf')->ignore($id)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['required', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'hired_at' => ['nullable', 'date'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
