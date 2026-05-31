<?php

namespace App\Services\Security;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class MasterProtectionService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function isProtected(User $user): bool
    {
        return $user->isMaster();
    }

    public function activeMasterCount(): int
    {
        return User::query()
            ->active()
            ->where(function ($query): void {
                $query->where('role', 'master')
                    ->orWhereHas('roles', fn ($query) => $query->where('name', 'master'));
            })
            ->count();
    }

    public function isLastActiveMaster(User $user): bool
    {
        return $user->isMaster() && $user->active_for_auth && $this->activeMasterCount() <= 1;
    }

    public function assertCanBeManagedBy(User $actor, User $target): void
    {
        if ($target->isMaster() && ! $actor->isMaster()) {
            $this->deny('Ação bloqueada por política de proteção administrativa. Apenas outro master pode editar um usuário master.');
        }
    }

    public function assertCanDeactivate(User $actor, User $target): void
    {
        $this->assertCanBeManagedBy($actor, $target);

        if ($this->isLastActiveMaster($target)) {
            $this->deny('Este usuário é o último master ativo e não pode ser desativado.');
        }
    }

    public function assertCanChangeRole(User $actor, User $target, string $newRole): void
    {
        $this->assertCanBeManagedBy($actor, $target);

        if ($target->isMaster() && $newRole !== 'master' && $this->isLastActiveMaster($target)) {
            $this->deny('Este usuário é o último master ativo e não pode perder a role master.');
        }

        if ($newRole === 'master' && ! $actor->hasPermission('master.protect')) {
            $this->deny('A promoção para master exige permissão administrativa crítica.');
        }
    }

    public function assertCanForceLogout(User $actor, User $target): void
    {
        $this->assertCanBeManagedBy($actor, $target);

        if ($this->isLastActiveMaster($target) && ! $actor->is($target)) {
            $this->deny('O último master ativo não pode ter suas sessões encerradas por outro usuário.');
        }
    }

    public function assertCanDelete(User $actor, User $target): void
    {
        $this->assertCanBeManagedBy($actor, $target);

        if ($target->isMaster()) {
            $this->deny('Usuários master são protegidos contra exclusão operacional.');
        }
    }

    private function deny(string $message): never
    {
        $this->auditLogger->blocked('security.master_protection_blocked', request()->user(), [
            'message' => $message,
        ], request());

        app(NotificationService::class)->notifyMasters([
            'title' => 'Ação bloqueada contra master',
            'message' => 'Uma política de proteção master bloqueou uma tentativa administrativa sensível.',
            'category' => 'security',
            'severity' => 'critical',
            'metadata' => ['reason' => $message],
            'action_url' => route('administration.security.index'),
            'action_label' => 'Revisar segurança',
            'mail' => true,
        ]);

        throw ValidationException::withMessages(['security' => $message]);
    }
}
