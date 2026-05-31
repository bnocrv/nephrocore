<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Http\Requests\StorePatientDocumentCategoryRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientDocumentCategoryRequest;
use App\Modules\Clinical\Models\PatientDocumentCategory;
use App\Modules\Clinical\Services\PatientDocumentCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PatientDocumentCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', PatientDocumentCategory::class);

        return view('pages.clinical.document-categories.index', [
            'categories' => PatientDocumentCategory::query()->with('unit')->orderBy('sort_order')->orderBy('name')->paginate(20),
            'units' => Unit::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StorePatientDocumentCategoryRequest $request, PatientDocumentCategoryService $categories): RedirectResponse
    {
        $this->authorize('create', PatientDocumentCategory::class);
        $categories->create($this->booleanData($request->validated()), $request->user(), $request);

        return back()->with('success', 'Categoria documental criada.');
    }

    public function update(UpdatePatientDocumentCategoryRequest $request, PatientDocumentCategory $category, PatientDocumentCategoryService $categories): RedirectResponse
    {
        $this->authorize('update', $category);
        $categories->update($category, $this->booleanData($request->validated()), $request->user(), $request);

        return back()->with('success', 'Categoria documental atualizada.');
    }

    private function booleanData(array $data): array
    {
        foreach (['requires_expiration_date', 'requires_approval', 'is_required', 'active'] as $field) {
            $data[$field] = (bool) ($data[$field] ?? false);
        }

        return $data;
    }
}
