<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Services\ProfessionalAvailabilityService;
use Illuminate\Http\Request;

class ProfessionalSearchController extends Controller
{
    public function __invoke(Request $r, ProfessionalAvailabilityService $s)
    {
        abort_unless($r->user()->hasPermission('healthcare_professionals.view'), 403);

        return response()->json(['professionals' => $s->availableForUnit((int) ($r->integer('unit_id') ?: session('current_unit_id')), $r->string('professional_type')->toString() ?: null)]);
    }
}
