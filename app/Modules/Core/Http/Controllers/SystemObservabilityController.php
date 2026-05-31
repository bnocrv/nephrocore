<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\SystemHealthService;
use App\Modules\Core\Services\SystemMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemObservabilityController extends Controller
{
    public function health(Request $request, SystemHealthService $health, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('system.health.view'), 403);
        $audit->info('system.health_viewed', null, ['user_id' => $request->user()->id], $request);
        $payload = $health->check();

        return response()->json($payload, $payload['status'] === 'ok' ? 200 : 503);
    }

    public function metrics(Request $request, SystemMetricsService $metrics, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('system.metrics.view'), 403);
        $audit->info('system.metrics_viewed', null, ['user_id' => $request->user()->id], $request);

        return response()->json($metrics->snapshot());
    }
}
