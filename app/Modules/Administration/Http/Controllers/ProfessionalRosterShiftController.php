<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Http\Requests\StoreProfessionalRosterShiftRequest;
use App\Modules\Administration\Models\ProfessionalRoster;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Services\ProfessionalRosterShiftService;

class ProfessionalRosterShiftController extends Controller
{
    public function store(StoreProfessionalRosterShiftRequest $r, ProfessionalRoster $roster, ProfessionalRosterShiftService $s)
    {
        $this->authorize('create', ProfessionalRosterShift::class);
        $s->create($roster, $r->validated() + ['required' => $r->boolean('required', true)], $r->user());

        return back();
    }

    public function update(StoreProfessionalRosterShiftRequest $r, ProfessionalRoster $roster, ProfessionalRosterShift $shift, ProfessionalRosterShiftService $s)
    {
        abort_unless($shift->roster_id === $roster->id, 404);
        $this->authorize('update', $shift);
        $s->update($shift, $r->validated() + ['required' => $r->boolean('required')], $r->user());

        return back();
    }

    public function cancel(ProfessionalRoster $roster, ProfessionalRosterShift $shift, ProfessionalRosterShiftService $s)
    {
        abort_unless($shift->roster_id === $roster->id, 404);
        $this->authorize('update', $shift);
        $s->cancel($shift, request()->user());

        return back();
    }
}
