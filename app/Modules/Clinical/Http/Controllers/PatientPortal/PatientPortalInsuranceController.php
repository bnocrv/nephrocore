<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PatientPortalInsuranceController extends Controller
{
    public function index(): View
    {
        $patient = auth('patient')->user()->patient;

        return view('patient-portal.insurance.index', ['insurances' => $patient->activeInsurances()->with('provider', 'plan')->get()]);
    }
}
