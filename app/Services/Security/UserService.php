<?php

namespace App\Services\Security;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Core\Services\NotificationService;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly MasterProtectionService $masterProtectionService,
    ) {}

    public function create(array $data, Request $request): User
    {
        return DB::transaction(function () use ($data, $request): User {
            $user = User::create([
                ...Arr::except($data, ['password_confirmation']),
                'active' => (bool) ($data['is_active'] ?? $data['active'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? false),
                'must_change_password' => (bool) ($data['must_change_password'] ?? true),
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            $this->syncPrimaryRole($user, $data['role']);
            $this->auditLogService->record('user.created', $user, [], $user->only([
                'first_name', 'last_name', 'email', 'role', 'active', 'is_active',
            ]), $request);

            app(NotificationService::class)->notifyAdmins([
                'title' => 'Novo usuário criado',
                'message' => "A conta de {$user->full_name} foi criada com perfil {$user->role}.",
                'category' => 'administration',
                'severity' => 'info',
                'metadata' => ['target_user_id' => $user->id, 'role' => $user->role],
                'action_url' => route('administration.users.show', $user),
                'action_label' => 'Ver usuário',
            ]);

            return $user;
        });
    }

    public function update(User $user, array $data, Request $request): User
    {
        return DB::transaction(function () use ($user, $data, $request): User {
            $this->masterProtectionService->assertCanBeManagedBy($request->user(), $user);
            $this->masterProtectionService->assertCanChangeRole($request->user(), $user, $data['role']);

            if (! (bool) ($data['is_active'] ?? $data['active'] ?? false)) {
                $this->masterProtectionService->assertCanDeactivate($request->user(), $user);
            }

            $oldValues = $user->only([
                'first_name', 'last_name', 'email', 'role', 'active', 'is_active', 'must_change_password', 'phone', 'document', 'cpf', 'birth_date',
            ]);

            if (blank($data['password'] ?? null)) {
                unset($data['password'], $data['password_confirmation']);
            }

            $user->fill([
                ...Arr::except($data, ['password_confirmation']),
                'active' => (bool) ($data['is_active'] ?? $data['active'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? false),
                'must_change_password' => (bool) ($data['must_change_password'] ?? false),
                'updated_by' => $request->user()?->id,
            ])->save();

            $this->syncPrimaryRole($user, $data['role']);
            $this->invalidateSessionsWhenInactive($user);
            $this->auditLogService->record('user.updated', $user, $oldValues, $user->fresh()->only(array_keys($oldValues)), $request);

            return $user;
        });
    }

    public function toggleStatus(User $user, Request $request): User
    {
        if ($user->active_for_auth) {
            $this->masterProtectionService->assertCanDeactivate($request->user(), $user);
        }

        $oldValues = ['active' => $user->active, 'is_active' => $user->is_active];

        $user->forceFill([
            'active' => ! $user->active_for_auth,
            'is_active' => ! $user->is_active,
            'updated_by' => $request->user()?->id,
        ])->save();

        $this->auditLogService->record('user.status_toggled', $user, $oldValues, [
            'active' => $user->active,
            'is_active' => $user->is_active,
        ], $request);

        $this->invalidateSessionsWhenInactive($user);

        return $user;
    }

    private function syncPrimaryRole(User $user, string $roleSlug): void
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        $user->syncRoles([$role->name]);
        $user->legacyRoles()->sync([$role->id]);
    }

    private function invalidateSessionsWhenInactive(User $user): void
    {
        if ($user->active_for_auth) {
            return;
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();
    }
}
