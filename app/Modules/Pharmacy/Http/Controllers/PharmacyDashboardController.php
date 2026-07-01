<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pharmacy\Services\PharmacyDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyDashboardController extends Controller
{
    public function __invoke(Request $r, PharmacyDashboardService $s): View
    {
        abort_unless($r->user()->hasPermission('pharmacy.dashboard'), 403);

        return view('pages.pharmacy.dashboard', ['metrics' => $s->metrics(session('current_unit_id'))]);
    }
}
