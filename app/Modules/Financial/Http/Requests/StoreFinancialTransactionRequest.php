<?php

namespace App\Modules\Financial\Http\Requests;

use App\Modules\Financial\Enums\FinancialTransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFinancialTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('financial_transactions.create') ?? false;
    }

    public function rules(): array
    {
        return ['financial_account_id' => ['nullable', 'exists:financial_accounts,id'], 'cost_center_id' => ['nullable', 'exists:financial_cost_centers,id'], 'category_id' => ['nullable', 'exists:financial_categories,id'], 'patient_id' => ['nullable', 'exists:patients,id'], 'supplier_id' => ['nullable', 'exists:inventory_suppliers,id'], 'transaction_type' => ['required', Rule::enum(FinancialTransactionType::class)], 'document_number' => ['nullable', 'string', 'max:120'], 'due_date' => ['nullable', 'date'], 'amount' => ['required', 'numeric', 'gt:0'], 'discount_amount' => ['nullable', 'numeric', 'min:0'], 'interest_amount' => ['nullable', 'numeric', 'min:0'], 'penalty_amount' => ['nullable', 'numeric', 'min:0'], 'description' => ['nullable', 'string'], 'notes' => ['nullable', 'string']];
    }
}
