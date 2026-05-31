<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\PatientDocumentCategory;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PatientDocumentCategoryService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(array $data, User $actor, ?Request $request = null): PatientDocumentCategory
    {
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        $data['created_by'] = $actor->id;
        $data['updated_by'] = $actor->id;
        $category = PatientDocumentCategory::query()->create($data);
        $this->auditLogger->success('patient_document_categories.created', $category, ['category_id' => $category->id, 'unit_id' => $category->unit_id], $request);

        return $category;
    }

    public function update(PatientDocumentCategory $category, array $data, User $actor, ?Request $request = null): PatientDocumentCategory
    {
        $old = $category->only(array_keys($data));
        $data['slug'] = $data['slug'] ?? Str::slug($data['name'] ?? $category->name);
        $data['updated_by'] = $actor->id;
        $category->fill($data)->save();
        $this->auditLogger->success('patient_document_categories.updated', $category, ['category_id' => $category->id, 'unit_id' => $category->unit_id, 'old_values' => $old], $request);

        return $category->refresh();
    }
}
