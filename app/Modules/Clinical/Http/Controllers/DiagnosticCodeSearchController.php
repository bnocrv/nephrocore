<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\DiagnosticCodeReference;
use App\Modules\Clinical\Services\DiagnosticCodeReferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiagnosticCodeSearchController extends Controller
{
    public function __invoke(Request $request, DiagnosticCodeReferenceService $service): JsonResponse
    {
        $this->authorize('search', DiagnosticCodeReference::class);
        $results = $service->search($request->only(['q', 'search', 'code_system', 'per_page']), $request);

        return response()->json([
            'data' => collect($results->items())->map(fn (DiagnosticCodeReference $reference): array => [
                'id' => $reference->id,
                'code_system' => $reference->code_system,
                'code' => $reference->code,
                'label' => "{$reference->display_system} {$reference->code} · {$reference->short_description}",
                'short_description' => $reference->short_description,
                'category' => $reference->category,
            ])->values(),
        ]);
    }
}
