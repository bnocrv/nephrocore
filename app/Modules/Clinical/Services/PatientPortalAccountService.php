<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PatientPortalAccountService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
        private readonly PatientPortalInvitationService $invitations,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PatientPortalAccount
    {
        $account = PatientPortalAccount::query()->updateOrCreate([
            'patient_id' => $patient->id,
        ], [
            'unit_id' => $patient->unit_id,
            'email' => $data['email'],
            'active' => (bool) ($data['active'] ?? false),
            'password' => isset($data['password']) ? Hash::make($data['password']) : null,
        ]);

        $this->auditLogger->success('patient_portal.account_created', $account, $this->meta($account), $request);
        $this->notifications->notifyPermission('patient_portal.view', [
            'title' => 'Conta do portal criada',
            'message' => "Portal criado para {$patient->display_name}.",
            'category' => 'clinical',
            'severity' => 'info',
            'unit_id' => $patient->unit_id,
            'metadata' => $this->meta($account),
            'action_url' => route('clinical.patients.show', $patient),
            'action_label' => 'Ver paciente',
        ]);

        return $account->refresh();
    }

    public function invite(PatientPortalAccount $account, User $actor, ?Request $request = null): PatientPortalAccount
    {
        return $this->invitations->generate($account, $actor, $request);
    }

    public function deactivate(PatientPortalAccount $account, User $actor, ?Request $request = null): PatientPortalAccount
    {
        $account->forceFill(['active' => false])->save();
        $this->auditLogger->warning('patient_portal.account_deactivated', $account, $this->meta($account), $request);

        return $account->refresh();
    }

    public function reactivate(PatientPortalAccount $account, User $actor, ?Request $request = null): PatientPortalAccount
    {
        $account->forceFill(['active' => true])->save();
        $this->auditLogger->success('patient_portal.account_reactivated', $account, $this->meta($account), $request);

        return $account->refresh();
    }

    public function resetAccess(PatientPortalAccount $account, User $actor, ?Request $request = null): PatientPortalAccount
    {
        $account->forceFill(['password' => null, 'active' => false])->save();
        $this->auditLogger->warning('patient_portal.access_reset', $account, $this->meta($account), $request);

        return $this->invite($account, $actor, $request);
    }

    private function meta(PatientPortalAccount $account): array
    {
        return ['patient_id' => $account->patient_id, 'portal_account_id' => $account->id, 'unit_id' => $account->unit_id];
    }
}
