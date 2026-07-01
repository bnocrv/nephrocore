<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Services\ProfessionalRosterDashboardService;

class ProfessionalRosterDashboardController extends Controller
{
    public function __invoke(ProfessionalRosterDashboardService $s)
    {
        abort_unless(request()->user()->hasPermission('professional_rosters.view'), 403);

        return view('pages.administration.rosters.dashboard', ['metrics' => $s->metrics()]);
    }
}
