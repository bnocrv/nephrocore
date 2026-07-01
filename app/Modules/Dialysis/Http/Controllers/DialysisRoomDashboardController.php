<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Enums\DialysisStationCompositeStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\DialysisRoomDashboardService;
use App\Modules\Dialysis\Services\DialysisRoomMapService;
use App\Policies\DialysisRoomDashboardPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DialysisRoomDashboardController extends Controller
{
    /** @var array<string, bool> */
    private static array $liveDataAuditKeys = [];

    public function __construct(
        private readonly DialysisRoomDashboardService $dashboard,
        private readonly DialysisRoomMapService $map,
        private readonly AuditLogger $audit,
        private readonly DialysisRoomDashboardPolicy $policy,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->policy->view($request->user()), 403);

        $data = $this->dashboard->overview($request->query(), $request->user());
        $this->audit->info('dialysis_room_dashboard.accessed', null, [
            'unit_id' => session('current_unit_id'),
            'filters' => $data['filters'],
        ], $request);

        return view('pages.dialysis.room-dashboard.index', [
            'dashboard' => $data,
            'shifts' => HemodialysisSessionShift::cases(),
            'statuses' => DialysisStationCompositeStatus::cases(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless($this->policy->liveData($request->user()), 403);

        $this->auditLiveDataOnce($request);

        return response()->json($this->dashboard->overview($request->query(), $request->user()));
    }

    public function station(Request $request, DialysisStation $station): JsonResponse
    {
        abort_unless($this->policy->station($request->user(), $station), 403);

        return response()->json([
            'station' => $this->map->station($station, $request->user(), $request->query()),
            'last_updated_at' => now()->toIso8601String(),
        ]);
    }

    public function quickView(Request $request, HemodialysisSession $session): JsonResponse
    {
        abort_unless($this->policy->quickView($request->user(), $session), 403);

        $session->load([
            'patient',
            'machine',
            'station.room',
            'sessionPrescription',
            'latestLiveSnapshot',
            'openMonitoringAlerts',
            'incidents',
        ]);

        $this->audit->info('dialysis_room_dashboard.quick_viewed', $session, [
            'unit_id' => $session->unit_id,
            'patient_id' => $session->patient_id,
        ], $request);

        return response()->json([
            'patient' => [
                'id' => $session->patient?->id,
                'display_name' => $session->patient?->display_name,
                'registration_number' => $session->patient?->registration_number,
                'age' => $session->patient?->age,
            ],
            'session' => [
                'id' => $session->id,
                'number' => $session->session_number,
                'status' => $session->display_status,
                'shift' => $session->display_shift,
                'started_at' => $session->started_at?->format('d/m/Y H:i'),
                'target_ultrafiltration' => $session->target_ultrafiltration,
                'achieved_ultrafiltration' => $session->latestLiveSnapshot?->ultrafiltration_volume ?? $session->achieved_ultrafiltration,
                'requires_medical_review' => (bool) $session->requires_medical_review,
            ],
            'machine' => [
                'id' => $session->machine?->id,
                'name' => $session->machine?->display_name,
                'status' => $session->machine?->display_status,
            ],
            'station' => [
                'id' => $session->station?->id,
                'code' => $session->station?->code,
                'room' => $session->station?->room?->name,
            ],
            'prescription' => [
                'applied' => (bool) $session->sessionPrescription,
                'status' => $session->sessionPrescription?->display_status,
                'has_overrides' => (bool) $session->sessionPrescription?->has_overrides,
            ],
            'latest_snapshot' => $session->latestLiveSnapshot,
            'alerts' => $session->openMonitoringAlerts,
            'incidents' => $session->incidents,
            'actions_available' => [
                'open_session' => $request->user()->hasPermission('hemodialysis_sessions.view'),
                'register_measurement' => $request->user()->hasPermission('hemodialysis_monitoring.create_measurement'),
                'register_incident' => $request->user()->hasPermission('hemodialysis_incidents.create'),
                'open_record' => $request->user()->hasPermission('clinical.view') || $request->user()->hasPermission('patients.view'),
            ],
        ]);
    }

    private function auditLiveDataOnce(Request $request): void
    {
        $key = 'audit.dialysis_room_dashboard.live_data_accessed';

        if ($request->session()->has($key)) {
            return;
        }

        $auditKey = $this->liveDataAuditKey($key);

        if (isset(self::$liveDataAuditKeys[$auditKey])) {
            $request->session()->put($key, now()->toIso8601String());

            return;
        }

        if ($this->liveDataAuditWasRecentlyRecorded(session('current_unit_id'))) {
            $request->session()->put($key, now()->toIso8601String());

            return;
        }

        if (! Cache::add($auditKey, true, now()->addHour())) {
            $request->session()->put($key, now()->toIso8601String());

            return;
        }

        self::$liveDataAuditKeys[$auditKey] = true;
        $request->session()->put($key, now()->toIso8601String());
        $this->audit->info('dialysis_room_dashboard.live_data_accessed', null, [
            'unit_id' => session('current_unit_id'),
            'polling_audit' => 'throttled_once_per_unit_hour',
        ], $request);
    }

    private function liveDataAuditWasRecentlyRecorded(int|string|null $unitId): bool
    {
        return DB::table('audit_logs')
            ->where('event', 'dialysis_room_dashboard.live_data_accessed')
            ->where('metadata->unit_id', $unitId)
            ->where('occurred_at', '>=', now()->startOfHour())
            ->exists();
    }

    private function liveDataAuditKey(string $key): string
    {
        return implode(':', [
            $key,
            session('current_unit_id') ?? 'no-unit',
            now()->format('YmdH'),
        ]);
    }
}
