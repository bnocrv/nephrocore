<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Operations\Services\OperationalAlertAggregatorService;
use App\Modules\Operations\Services\OperationalFlowService;
use App\Modules\Operations\Services\OperationalRealtimePanelService;
use App\Modules\Operations\Services\OperationalUnitSnapshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperationalRealtimePanelController extends Controller
{
    public function index(Request $request, OperationalRealtimePanelService $panel, AuditLogger $audit): View
    {
        abort_unless($request->user()->hasPermission('operations_realtime_panel.view'), 403);
        $payload = $panel->panel($request->user());
        $audit->info('operations.realtime_panel.viewed', null, ['unit_id' => $payload['unit']['id']], $request);

        return view('pages.operations.realtime-panel.index', ['payload' => $payload]);
    }

    public function data(Request $request, OperationalRealtimePanelService $panel): JsonResponse
    {
        abort_unless($request->user()->hasPermission('operations_realtime_panel.live_data'), 403);

        return response()->json($panel->liveData($request->user()));
    }

    public function unitSnapshot(Request $request, OperationalUnitSnapshotService $snapshot, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('operations_realtime_panel.unit_snapshot'), 403);
        $data = $snapshot->snapshot($request->user());
        $audit->info('operations.realtime_panel.snapshot_viewed', null, ['unit_id' => $data['unit_id']], $request);

        return response()->json($data);
    }

    public function alerts(Request $request, OperationalAlertAggregatorService $alerts): JsonResponse
    {
        abort_unless($request->user()->hasPermission('operations_realtime_panel.alerts'), 403);

        return response()->json(['alerts' => $alerts->alerts($request->user()), 'last_updated_at' => now()->toIso8601String()]);
    }

    public function flow(Request $request, OperationalFlowService $flow): JsonResponse
    {
        abort_unless($request->user()->hasPermission('operations_realtime_panel.flow'), 403);

        return response()->json(['flow' => $flow->flow($request->user()), 'last_updated_at' => now()->toIso8601String()]);
    }
}
