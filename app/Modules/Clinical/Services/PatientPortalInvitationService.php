<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientPortalInvitationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function generate(PatientPortalAccount $account, ?User $actor = null, ?Request $request = null): PatientPortalAccount
    {
        $token = Str::random(64);
        $account->forceFill([
            'invitation_token' => hash('sha256', $token),
            'invitation_sent_at' => now(),
            'invitation_accepted_at' => null,
            'metadata' => array_merge($account->metadata ?? [], ['last_invitation_url' => route('patient-portal.invite.show', $token, false)]),
        ])->save();

        $this->auditLogger->success('patient_portal.invitation_sent', $account, $this->meta($account) + ['actor_id' => $actor?->id], $request);

        return $account->refresh();
    }

    public function accountForToken(string $token): PatientPortalAccount
    {
        $account = PatientPortalAccount::query()
            ->where('invitation_token', hash('sha256', $token))
            ->first();

        if (! $account || ! $account->invitation_sent_at || $account->invitation_sent_at->lt(now()->subDays(7))) {
            throw ValidationException::withMessages(['token' => 'Convite inválido ou expirado.']);
        }

        return $account;
    }

    public function accept(string $token, array $data, ?Request $request = null): PatientPortalAccount
    {
        $account = $this->accountForToken($token);
        $account->forceFill([
            'password' => Hash::make($data['password']),
            'terms_accepted_at' => now(),
            'privacy_policy_accepted_at' => now(),
        ])->save();
        $account->markInvitationAccepted();

        $this->auditLogger->success('patient_portal.invitation_accepted', $account, $this->meta($account), $request);

        return $account->refresh();
    }

    private function meta(PatientPortalAccount $account): array
    {
        return ['patient_id' => $account->patient_id, 'portal_account_id' => $account->id, 'unit_id' => $account->unit_id];
    }
}
