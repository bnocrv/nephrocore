<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PatientPortalNotificationController extends Controller
{
    public function index(): View
    {
        return view('patient-portal.notifications.index', ['notices' => collect([['title' => 'Portal ativo', 'message' => 'Você verá aqui avisos liberados pela equipe.']])]);
    }
}
