<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PatientPortalPreferenceController extends Controller
{
    public function index(): View
    {
        return view('patient-portal.preferences', ['account' => auth('patient')->user()]);
    }
}
