<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\DialysisMachineEventSeverity;
use App\Modules\Dialysis\Enums\DialysisMachineEventStatus;
use App\Modules\Dialysis\Enums\DialysisMachineEventType;
use App\Modules\Dialysis\Models\DialysisMachineEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDialysisMachineEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [DialysisMachineEvent::class, $this->route('machine')]) ?? false;
    }

    public function rules(): array
    {
        return ['event_type' => ['required', Rule::enum(DialysisMachineEventType::class)], 'severity' => ['nullable', Rule::enum(DialysisMachineEventSeverity::class)], 'title' => ['required', 'max:255'], 'description' => ['nullable', 'string'], 'occurred_at' => ['nullable', 'date'], 'performed_by' => ['nullable', 'exists:users,id'], 'vendor_name' => ['nullable', 'max:255'], 'service_order_number' => ['nullable', 'max:255'], 'cost' => ['nullable', 'numeric', 'min:0'], 'next_due_at' => ['nullable', 'date'], 'status' => ['nullable', Rule::enum(DialysisMachineEventStatus::class)]];
    }
}
