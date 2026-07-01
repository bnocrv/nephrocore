<?php

namespace App\Modules\Financial\Http\Requests;

use App\Modules\Financial\Enums\FinancialTransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFinancialTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('financial_transactions.update') ?? false;
    }

    public function rules(): array
    {
        return ['financial_account_id' => ['nullable', 'exists:financial_accounts,id'], 'cost_center_id' => ['nullable', 'exists:financial_cost_centers,id'], 'category_id' => ['nullable', 'exists:financial_categories,id'], 'transaction_type' => ['sometimes', Rule::enum(FinancialTransactionType::class)], 'document_number' => ['nullable', 'string', 'max:120'], 'due_date' => ['nullable', 'date'], 'amount' => ['sometimes', 'numeric', 'gt:0'], 'discount_amount' => ['nullable', 'numeric', 'min:0'], 'interest_amount' => ['nullable', 'numeric', 'min:0'], 'penalty_amount' => ['nullable', 'numeric', 'min:0'], 'description' => ['nullable', 'string'], 'notes' => ['nullable', 'string']];
    }
}
