<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelHemodialysisOccurrenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('hemodialysis_schedule.cancel') ?? false;
    }

    public function rules(): array
    {
        return ['cancellation_reason' => 'required|string|max:2000'];
    }
}
