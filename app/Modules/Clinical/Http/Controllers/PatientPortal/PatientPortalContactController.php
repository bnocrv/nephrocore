<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PatientPortalContactController extends Controller
{
    public function index(): View
    {
        return view('patient-portal.contacts.index', ['contacts' => auth('patient')->user()->patient->activeContacts()->get()]);
    }
}
