<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Models\DialysisSector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDialysisSectorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DialysisSector::class) ?? false;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'code' => ['required', 'string', 'max:50', Rule::unique('dialysis_sectors')->where('unit_id', session('current_unit_id'))->withoutTrashed()], 'description' => ['nullable', 'string'], 'sector_type' => ['required', Rule::enum(DialysisSectorType::class)], 'active' => ['nullable', 'boolean'], 'sort_order' => ['nullable', 'integer', 'min:0']];
    }
}
