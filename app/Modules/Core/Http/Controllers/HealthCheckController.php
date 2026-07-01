<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Services\SystemHealthService;
use Illuminate\Http\JsonResponse;

class HealthCheckController extends Controller
{
    public function __invoke(SystemHealthService $health): JsonResponse
    {
        $payload = $health->check();

        return response()->json([
            'application' => 'NephroCore',
            'status' => $payload['status'],
            'timestamp' => now()->toIso8601String(),
        ], $payload['status'] === 'ok' ? 200 : 503);
    }
}
