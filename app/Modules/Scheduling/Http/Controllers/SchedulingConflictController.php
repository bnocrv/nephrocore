<?php

namespace App\Modules\Scheduling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Scheduling\Http\Requests\ResolveSchedulingConflictRequest;
use App\Modules\Scheduling\Models\SchedulingConflict;
use App\Modules\Scheduling\Services\SchedulingConflictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchedulingConflictController extends Controller
{
    public function index(Request $request): View
    {
        $conflicts = SchedulingConflict::query()->with(['patient', 'professional', 'station', 'machine'])->forCurrentUnit()->latest()->paginate(20);

        return view('pages.scheduling.conflicts.index', ['conflicts' => $conflicts]);
    }

    public function show(SchedulingConflict $conflict): View
    {
        return view('pages.scheduling.conflicts.show', ['conflict' => $conflict->load(['patient', 'professional', 'station', 'machine', 'resolver'])]);
    }

    public function resolve(ResolveSchedulingConflictRequest $request, SchedulingConflict $conflict, SchedulingConflictService $service): RedirectResponse
    {
        $service->resolve($conflict, $request->user(), $request->validated('resolution_notes'));

        return back()->with('success', 'Conflito resolvido.');
    }

    public function ignore(ResolveSchedulingConflictRequest $request, SchedulingConflict $conflict, SchedulingConflictService $service): RedirectResponse
    {
        $service->ignore($conflict, $request->user(), $request->validated('resolution_notes'));

        return back()->with('warning', 'Conflito ignorado.');
    }

    public function override(ResolveSchedulingConflictRequest $request, SchedulingConflict $conflict, SchedulingConflictService $service): RedirectResponse
    {
        $service->override($conflict, $request->user(), $request->validated('resolution_notes'));

        return back()->with('warning', 'Conflito sobrescrito com auditoria.');
    }
}
