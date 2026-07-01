<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Foundation\Http\FormRequest;

class GenerateSimulatedMonitoringDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('simulate', [HemodialysisSession::class, $this->route('session')]) ?? false;
    }

    public function rules(): array
    {
        return ['critical' => ['nullable', 'boolean']];
    }
}
