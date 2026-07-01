<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;
use Illuminate\Validation\ValidationException;

class MachineTelemetryIngestionService
{
    public function __construct(
        private readonly MachineTelemetryNormalizer $normalizer,
        private readonly HemodialysisMonitoringService $monitoring,
    ) {}

    public function ingest(array $payload, User $actor): HemodialysisSessionMeasurement
    {
        $session = $this->resolveSession($payload);
        $data = $this->normalizer->normalize($payload);

        if (($data['source_identifier'] ?? null) && $session->measurements()->where('source_identifier', $data['source_identifier'])->exists()) {
            return $session->measurements()->where('source_identifier', $data['source_identifier'])->latest('measured_at')->first();
        }

        return $this->monitoring->recordMeasurement($session, $data, $actor);
    }

    private function resolveSession(array $payload): HemodialysisSession
    {
        $query = HemodialysisSession::query()
            ->with(['sessionPrescription', 'patient'])
            ->where('status', HemodialysisSessionStatus::InProgress->value);

        if ($uuid = $payload['session_uuid'] ?? null) {
            $session = (clone $query)->where('uuid', $uuid)->first();
            if ($session) {
                return $session;
            }
        }

        if ($number = $payload['session_number'] ?? null) {
            $session = (clone $query)->where('session_number', $number)->first();
            if ($session) {
                return $session;
            }
        }

        $machine = $this->resolveMachine($payload);
        if ($machine) {
            $session = (clone $query)
                ->where('machine_id', $machine->id)
                ->whereDate('session_date', now()->toDateString())
                ->latest('started_at')
                ->first();
            if ($session) {
                return $session;
            }
        }

        throw ValidationException::withMessages([
            'session' => 'Não foi encontrada sessão HD em andamento para o payload recebido.',
        ]);
    }

    private function resolveMachine(array $payload): ?DialysisMachine
    {
        return DialysisMachine::query()
            ->when($payload['machine_id'] ?? null, fn ($q, $id) => $q->orWhereKey($id))
            ->when($payload['machine_uuid'] ?? null, fn ($q, $uuid) => $q->orWhere('uuid', $uuid))
            ->when($payload['machine_code'] ?? null, fn ($q, $code) => $q->orWhere('code', $code))
            ->when($payload['serial_number'] ?? null, fn ($q, $serial) => $q->orWhere('serial_number', $serial))
            ->first();
    }
}
