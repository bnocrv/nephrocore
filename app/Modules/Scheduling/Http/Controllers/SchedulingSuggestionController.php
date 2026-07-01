<?php

namespace App\Modules\Scheduling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Scheduling\Models\SchedulingSuggestion;
use App\Modules\Scheduling\Services\SchedulingSuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchedulingSuggestionController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.scheduling.suggestions.index', ['suggestions' => SchedulingSuggestion::query()->with(['patient', 'professional', 'station', 'machine'])->forCurrentUnit()->latest('score')->paginate(20)]);
    }

    public function accept(Request $request, SchedulingSuggestion $suggestion, SchedulingSuggestionService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('scheduling_suggestions.accept'), 403);
        $service->accept($suggestion, $request->user());

        return back()->with('success', 'Sugestão aceita.');
    }

    public function reject(Request $request, SchedulingSuggestion $suggestion, SchedulingSuggestionService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('scheduling_suggestions.reject'), 403);
        $service->reject($suggestion, $request->user());

        return back()->with('warning', 'Sugestão rejeitada.');
    }
}
