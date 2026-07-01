<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Dialysis\Services\MachineTelemetryIngestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MachineTelemetryIngestController extends Controller
{
    public function __invoke(Request $request, MachineTelemetryIngestionService $ingestion): JsonResponse
    {
        $this->authorizeToken($request);

        $measurement = $ingestion->ingest($request->all(), $this->actor());

        return response()->json([
            'status' => 'accepted',
            'measurement_id' => $measurement->id,
            'session_id' => $measurement->hemodialysis_session_id,
            'critical' => (bool) $measurement->is_critical,
            'source_identifier' => $measurement->source_identifier,
        ], 202);
    }

    private function authorizeToken(Request $request): void
    {
        $expected = (string) config('services.tdms.token');
        $provided = (string) ($request->bearerToken() ?: $request->header('X-NephroCore-TDMS-Token'));

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            throw ValidationException::withMessages(['token' => 'Token de integração TDMS inválido ou ausente.']);
        }
    }

    private function actor(): User
    {
        $email = (string) config('services.tdms.actor_email');

        return User::query()->where('email', $email)->first()
            ?? User::query()->where('is_active', true)->orderBy('id')->firstOrFail();
    }
}
