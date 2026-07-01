<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDialysisMachineStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('changeStatus', $this->route('machine')) ?? false;
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(DialysisMachineStatus::class)], 'block_reason' => ['nullable', 'max:255']];
    }
}
