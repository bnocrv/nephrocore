<?php

namespace App\Modules\Purchases\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchases\Services\PurchaseDashboardService;
use App\Modules\Purchases\Services\PurchaseSuggestionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseDashboardController extends Controller
{
    public function __invoke(Request $request, PurchaseDashboardService $dashboard, PurchaseSuggestionService $suggestions): View
    {
        abort_unless($request->user()->hasPermission('purchases.dashboard'), 403);

        return view('pages.purchases.dashboard', [
            'metrics' => $dashboard->metrics(session('current_unit_id')),
            'suggestions' => $suggestions->suggestions(session('current_unit_id'))->take(6),
        ]);
    }
}
