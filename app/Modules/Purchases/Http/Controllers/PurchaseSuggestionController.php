<?php

namespace App\Modules\Purchases\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchases\Services\PurchaseSuggestionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseSuggestionController extends Controller
{
    public function __invoke(Request $request, PurchaseSuggestionService $service): View
    {
        abort_unless($request->user()->hasPermission('purchase_suggestions.view'), 403);

        return view('pages.purchases.suggestions.index', ['suggestions' => $service->suggestions(session('current_unit_id'))]);
    }
}
