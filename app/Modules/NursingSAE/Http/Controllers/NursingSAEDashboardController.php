<?php

namespace App\Modules\NursingSAE\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingSAEDashboardService;
use App\Policies\NursingSAEPolicy;
use Illuminate\Http\Request;

class NursingSAEDashboardController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function __invoke(Request $request, NursingSAEDashboardService $service)
    {
        abort_unless($this->policy->dashboard($request->user()), 403);
        $metrics = $service->metrics();
        $recentRecords = NursingSAERecord::query()->with(['patient', 'session', 'latestEvolution'])->forCurrentUnit()->latest('opened_at')->limit(8)->get();

        return $request->wantsJson() ? response()->json(compact('metrics', 'recentRecords')) : view('pages.nursing-sae.dashboard', compact('metrics', 'recentRecords'));
    }
}
