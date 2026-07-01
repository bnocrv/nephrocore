<?php

namespace App\Modules\Scheduling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveSchedulingConflictRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('scheduling_conflicts.resolve') ?? false;
    }

    public function rules(): array
    {
        return ['resolution_notes' => ['required', 'string', 'min:5', 'max:2000']];
    }
}
