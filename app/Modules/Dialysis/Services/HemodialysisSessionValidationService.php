<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Validation\ValidationException;

class HemodialysisSessionValidationService
{
    public function patient(Patient $patient): void
    {
        if ((int) $patient->unit_id !== (int) session('current_unit_id') || $patient->status !== PatientStatus::Active->value || ! $patient->active) {
            throw ValidationException::withMessages(['patient_id' => 'Paciente ativo da unidade é obrigatório.']);
        }
    }

    public function station(?DialysisStation $station, ?HemodialysisSession $session = null): void
    {
        if (! $station) {
            throw ValidationException::withMessages(['station_id' => 'Estação/cadeira é obrigatória para iniciar a sessão.']);
        }
        if ((int) $station->unit_id !== (int) session('current_unit_id') || ! $station->active || $station->status !== DialysisStationStatus::Available->value || ! $station->available) {
            throw ValidationException::withMessages(['station_id' => 'Estação indisponível para início de sessão.']);
        }
        $busy = HemodialysisSession::query()->forCurrentUnit()->where('station_id', $station->id)->where('status', HemodialysisSessionStatus::InProgress->value)->when($session, fn ($query) => $query->whereKeyNot($session->id))->exists();
        if ($busy) {
            throw ValidationException::withMessages(['station_id' => 'Já existe sessão em andamento nesta estação.']);
        }
    }

    public function machine(?DialysisMachine $machine, ?HemodialysisSession $session = null): void
    {
        if (! $machine) {
            throw ValidationException::withMessages(['machine_id' => 'Máquina é obrigatória para iniciar a sessão.']);
        }
        if ((int) $machine->unit_id !== (int) session('current_unit_id') || ! $machine->active || $machine->blocked || ! $machine->available || $machine->status !== DialysisMachineStatus::Available->value) {
            throw ValidationException::withMessages(['machine_id' => 'Máquina bloqueada, em manutenção ou indisponível.']);
        }
        $busy = HemodialysisSession::query()->forCurrentUnit()->where('machine_id', $machine->id)->where('status', HemodialysisSessionStatus::InProgress->value)->when($session, fn ($query) => $query->whereKeyNot($session->id))->exists();
        if ($busy) {
            throw ValidationException::withMessages(['machine_id' => 'Já existe sessão em andamento nesta máquina.']);
        }
    }
}
