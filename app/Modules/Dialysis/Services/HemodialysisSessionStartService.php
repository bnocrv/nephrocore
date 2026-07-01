<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingChecklists\Services\NursingChecklistAutomationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HemodialysisSessionStartService
{
    public function __construct(private readonly HemodialysisSessionValidationService $validation, private readonly HemodialysisSessionService $sessions, private readonly NursingChecklistAutomationService $checklists) {}

    public function start(HemodialysisSession $session, array $data, User $actor, ?Request $request = null): HemodialysisSession
    {
        if (! in_array($session->status, [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value], true)) {
            throw ValidationException::withMessages(['status' => 'Apenas sessões agendadas ou aguardando podem ser iniciadas.']);
        }

        return DB::transaction(function () use ($session, $data, $actor, $request): HemodialysisSession {
            $session->loadMissing(['patient', 'station', 'machine']);
            $this->validation->patient($session->patient);
            $this->validation->station($session->station, $session);
            $this->validation->machine($session->machine, $session);
            $this->checklists->requireCompletedForStart($session);
            $session->station->forceFill(['status' => DialysisStationStatus::Occupied->value, 'available' => false, 'updated_by' => $actor->id])->save();
            $session->machine->forceFill(['status' => DialysisMachineStatus::InUse->value, 'available' => false, 'updated_by' => $actor->id])->save();
            $session->forceFill($data + ['status' => HemodialysisSessionStatus::InProgress->value, 'started_at' => $data['started_at'] ?? now(), 'started_by' => $actor->id, 'updated_by' => $actor->id])->save();
            $this->sessions->audit('hemodialysis_session.started', $session, [], $request);
            $this->sessions->timelineEvent($session, 'Sessão HD iniciada', 'info', $actor, $request);

            return $session->refresh();
        });
    }
}
