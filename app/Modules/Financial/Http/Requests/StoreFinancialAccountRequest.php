<?php

namespace App\Modules\Financial\Http\Requests;

use App\Modules\Financial\Enums\FinancialAccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFinancialAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('financial_accounts.manage') ?? false;
    }

    public function rules(): array
    {
        return ['bank_name' => ['nullable', 'string', 'max:160'], 'account_name' => ['required', 'string', 'max:160'], 'account_type' => ['required', Rule::enum(FinancialAccountType::class)], 'agency' => ['nullable', 'string', 'max:60'], 'account_number' => ['nullable', 'string', 'max:80'], 'balance' => ['nullable', 'numeric'], 'active' => ['nullable', 'boolean']];
    }
}
