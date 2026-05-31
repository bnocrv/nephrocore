<?php

namespace App\Modules\Scheduling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Scheduling\Models\SchedulingConflict;
use App\Modules\Scheduling\Models\SchedulingRule;
use App\Modules\Scheduling\Models\SchedulingSuggestion;
use App\Modules\Scheduling\Services\SchedulingSummaryService;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchedulingDashboardController extends Controller
{
    public function __invoke(Request $request, SchedulingSummaryService $summary): View
    {
        abort_unless($request->user()?->hasPermission('scheduling_conflicts.view'), 403);

        return view('pages.scheduling.index', [
            'summary' => $summary->dashboard((int) session('current_unit_id')),
            'rules' => SchedulingRule::query()
                ->where(fn ($query) => $query->whereNull('unit_id')->orWhere('unit_id', session('current_unit_id')))
                ->active()
                ->orderBy('sort_order')
                ->limit(5)
                ->get(),
            'conflicts' => SchedulingConflict::query()->with(['patient', 'professional'])->forCurrentUnit()->open()->latest()->limit(5)->get(),
            'suggestions' => SchedulingSuggestion::query()->with(['patient', 'professional'])->forCurrentUnit()->pending()->latest('score')->limit(5)->get(),
            'weekDays' => collect(range(0, 6))->map(function (int $offset): array {
                $date = today()->addDays($offset);

                return [
                    'date' => $date,
                    'occurrences' => HemodialysisScheduleOccurrence::query()
                        ->with(['patient', 'shift', 'station'])
                        ->forCurrentUnit()
                        ->whereDate('occurrence_date', $date)
                        ->orderBy('shift_id')
                        ->limit(8)
                        ->get(),
                ];
            }),
        ]);
    }
}
