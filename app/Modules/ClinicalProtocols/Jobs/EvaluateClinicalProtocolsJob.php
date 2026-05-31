<?php

namespace App\Modules\ClinicalProtocols\Jobs;

use App\Modules\Clinical\Models\Patient;
use App\Modules\ClinicalProtocols\Services\ClinicalProtocolEngineService;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EvaluateClinicalProtocolsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public ?int $patientId = null, public ?int $sessionId = null) {}

    public function handle(ClinicalProtocolEngineService $engine): void
    {
        if ($this->sessionId) {
            $session = HemodialysisSession::query()->with('patient')->find($this->sessionId);
            if ($session) {
                $engine->evaluateSession($session);
            }

            return;
        }

        if ($this->patientId) {
            $patient = Patient::query()->find($this->patientId);
            if ($patient) {
                $engine->evaluatePatient($patient);
            }

            return;
        }

        Patient::query()->active()->chunkById(100, fn ($patients) => $patients->each(fn (Patient $patient) => $engine->evaluatePatient($patient)));
    }
}
