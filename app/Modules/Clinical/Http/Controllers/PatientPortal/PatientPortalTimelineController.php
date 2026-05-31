<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Services\PatientPortalTimelineService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientPortalTimelineController extends Controller
{
    public function index(Request $request, PatientPortalTimelineService $timeline): View
    {
        $account = auth('patient')->user();
        $timeline->auditView($account, $request);

        return view('patient-portal.timeline.index', ['events' => $timeline->query($account)->paginate(12)]);
    }
}
