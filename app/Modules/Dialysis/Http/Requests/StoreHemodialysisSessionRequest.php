<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHemodialysisSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', HemodialysisSession::class) ?? false;
    }

    public function rules(): array
    {
        return ['patient_id' => ['required', Rule::exists('patients', 'id')->where('unit_id', session('current_unit_id'))], 'session_date' => ['required', 'date'], 'shift' => ['required', Rule::enum(HemodialysisSessionShift::class)], 'status' => ['nullable', Rule::enum(HemodialysisSessionStatus::class)], 'session_type' => ['required', Rule::enum(HemodialysisSessionType::class)], 'scheduled_start_at' => ['nullable', 'date'], 'scheduled_end_at' => ['nullable', 'date', 'after_or_equal:scheduled_start_at'], 'station_id' => ['nullable', Rule::exists('dialysis_stations', 'id')->where('unit_id', session('current_unit_id'))], 'machine_id' => ['nullable', Rule::exists('dialysis_machines', 'id')->where('unit_id', session('current_unit_id'))], 'vascular_access_id' => ['nullable', 'integer'], 'nurse_responsible_id' => ['nullable', 'exists:users,id'], 'technician_responsible_id' => ['nullable', 'exists:users,id'], 'pre_weight' => ['nullable', 'numeric', 'min:0'], 'dry_weight' => ['nullable', 'numeric', 'min:0'], 'target_ultrafiltration' => ['nullable', 'numeric', 'min:0'], 'pre_session_notes' => ['nullable', 'string'], 'nursing_notes' => ['nullable', 'string']];
    }
}
