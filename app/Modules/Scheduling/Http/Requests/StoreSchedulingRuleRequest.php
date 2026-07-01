<?php

namespace App\Modules\Scheduling\Http\Requests;

use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingRuleType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchedulingRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('scheduling_rules.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'rule_type' => ['required', Rule::enum(SchedulingRuleType::class)],
            'context_type' => ['required', Rule::enum(SchedulingContextType::class)],
            'severity' => ['required', Rule::enum(SchedulingSeverity::class)],
            'active' => ['boolean'],
            'blocks_scheduling' => ['boolean'],
            'configuration' => ['nullable', 'array'],
            'sort_order' => ['nullable', 'integer'],
        ];
    }
}
