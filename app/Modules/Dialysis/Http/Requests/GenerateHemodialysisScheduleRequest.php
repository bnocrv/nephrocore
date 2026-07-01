<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateHemodialysisScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('hemodialysis_schedule.generate') ?? false;
    }

    public function rules(): array
    {
        return ['from' => 'required|date', 'until' => 'required|date|after_or_equal:from'];
    }
}
