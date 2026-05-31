<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdatePatientTimelineEventRequest extends StorePatientTimelineEventRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_timeline.update') ?? false;
    }
}
