<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Services\DialysisCapacityService;
use App\Modules\Dialysis\Services\DialysisFacilityMapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisFacilityController extends Controller
{
    public function index(DialysisCapacityService $capacity): View
    {
        abort_unless(request()->user()?->hasPermission('dialysis_facility.view'), 403);

        return view('pages.dialysis.facility.index', ['summary' => $capacity->summary()]);
    }

    public function map(Request $request, DialysisFacilityMapService $map, AuditLogger $audit): View
    {
        abort_unless($request->user()?->hasPermission('dialysis_facility.view'), 403);
        $audit->info('dialysis_facility.map_viewed', null, ['unit_id' => session('current_unit_id'), 'room_id' => $request->integer('room_id') ?: null], $request);

        return view('pages.dialysis.facility.map', ['map' => $map->map($request->integer('room_id') ?: null), 'rooms' => DialysisRoom::query()->forCurrentUnit()->orderBy('name')->get(), 'selectedRoom' => $request->integer('room_id')]);
    }
}
