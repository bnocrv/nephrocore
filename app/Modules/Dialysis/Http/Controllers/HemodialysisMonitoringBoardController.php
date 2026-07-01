<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\HemodialysisMonitoringBoardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisMonitoringBoardController extends Controller
{
    public function __invoke(Request $request, HemodialysisMonitoringBoardService $board, AuditLogger $audit): View
    {
        $this->authorize('viewAny', HemodialysisSession::class);
        $audit->info('hemodialysis_monitoring.board_accessed', null, ['unit_id' => session('current_unit_id')], $request);

        return view('pages.dialysis.monitoring.board', ['summary' => $board->summary(), 'rooms' => $board->rooms()]);
    }
}
