<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Services\ProfessionalWorkloadService;

class ProfessionalWorkloadController extends Controller
{
    public function __invoke(HealthcareProfessional $professional, ProfessionalWorkloadService $s)
    {
        $this->authorize('viewWorkload', $professional);

        return view('pages.administration.professionals.workload', $s->summary($professional));
    }
}
