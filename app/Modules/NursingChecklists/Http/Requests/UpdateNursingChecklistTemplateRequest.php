<?php

namespace App\Modules\NursingChecklists\Http\Requests;

class UpdateNursingChecklistTemplateRequest extends StoreNursingChecklistTemplateRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('nursing_checklist_templates.update') ?? false;
    }
}
