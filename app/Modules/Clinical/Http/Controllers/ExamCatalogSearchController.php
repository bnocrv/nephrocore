<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Services\ExamCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamCatalogSearchController extends Controller
{
    public function __invoke(Request $request, ExamCatalogService $service): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('exam_catalog.view'), 403);
        $items = $service->search($request->only(['q', 'category']), 20);

        return response()->json($items->through(fn ($item) => ['id' => $item->id, 'code' => $item->code, 'name' => $item->name, 'category' => $item->category, 'category_label' => $item->display_category, 'sample_type' => $item->sample_type, 'unit' => $item->unit_of_measure, 'reference_range' => $item->reference_range]));
    }
}
