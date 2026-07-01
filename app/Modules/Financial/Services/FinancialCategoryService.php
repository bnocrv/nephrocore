<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Models\FinancialCategory;
use Illuminate\Http\Request;

class FinancialCategoryService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor, ?Request $request = null): FinancialCategory
    {
        $category = FinancialCategory::query()->create($data + ['unit_id' => $data['unit_id'] ?? session('current_unit_id'), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('financial.category_created', $category, ['unit_id' => $category->unit_id, 'category_id' => $category->id], $request);

        return $category;
    }
}
