<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Services\ProfessionalShiftAttendanceService;

class ProfessionalShiftAttendanceController extends Controller
{
    public function checkIn(ProfessionalRosterShift $shift, ProfessionalShiftAttendanceService $s)
    {
        $this->authorize('manageAttendance', $shift);
        $s->checkIn($shift, request()->user());

        return back();
    }

    public function checkOut(ProfessionalRosterShift $shift, ProfessionalShiftAttendanceService $s)
    {
        $this->authorize('manageAttendance', $shift);
        $s->checkOut($shift, request()->user());

        return back();
    }

    public function absence(ProfessionalRosterShift $shift, ProfessionalShiftAttendanceService $s)
    {
        $this->authorize('manageAttendance', $shift);
        $s->absence($shift, request('absence_reason'));

        return back();
    }
}
