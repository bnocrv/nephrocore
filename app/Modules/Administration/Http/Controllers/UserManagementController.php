<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Administration\Http\Requests\StoreUserRequest;
use App\Modules\Administration\Http\Requests\UpdateUserRequest;
use App\Services\Security\SessionManagementService;
use App\Services\Security\UserAdministrationService;
use App\Services\Security\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request, SessionManagementService $sessionManagementService): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles')
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('document', 'like', "%{$search}%")
                        ->orWhere('cpf', 'like', "%{$search}%");
                });
            })
            ->when($request->string('role')->toString(), function ($query, string $role): void {
                $query->whereHas('roles', fn ($query) => $query->where('name', $role));
            })
            ->when($request->string('status')->toString(), function ($query, string $status): void {
                if ($status === 'active') {
                    $query->active();
                }

                if ($status === 'inactive') {
                    $query->where(fn ($query) => $query->where('active', false)->where('is_active', false));
                }
            })
            ->when($request->string('protected')->toString(), function ($query, string $protected): void {
                if ($protected === 'yes') {
                    $query->where(function ($query): void {
                        $query->where('role', 'master')
                            ->orWhereHas('roles', fn ($query) => $query->where('name', 'master'));
                    });
                }
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('pages.administration.users.index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('label')->get(),
            'filters' => $request->only(['search', 'role', 'status', 'protected']),
            'sessionCounts' => $users->getCollection()->mapWithKeys(fn (User $user) => [
                $user->id => $sessionManagementService->countUserSessions($user),
            ]),
        ]);
    }

    public function show(User $user, SessionManagementService $sessionManagementService): View
    {
        $this->authorize('view', $user);

        return view('pages.administration.users.show', [
            'user' => $user->load('roles', 'permissions'),
            'sessionCount' => $sessionManagementService->countUserSessions($user),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('pages.administration.users.create', [
            'roles' => $this->availableRoles(),
        ]);
    }

    public function store(StoreUserRequest $request, UserService $userService): RedirectResponse
    {
        $userService->create($request->validated(), $request);

        return redirect()->route('administration.users.index')->with('status', 'Usuario criado com RBAC enterprise e troca de senha controlada.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('pages.administration.users.edit', [
            'user' => $user->load('roles'),
            'roles' => $this->availableRoles(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UserService $userService): RedirectResponse
    {
        $userService->update($user, $request->validated(), $request);

        return redirect()->route('administration.users.index')->with('status', 'Usuario atualizado e permissoes sincronizadas.');
    }

    public function toggleStatus(Request $request, User $user, UserService $userService): RedirectResponse
    {
        $this->authorize('toggle', $user);

        if ($user->isMaster()) {
            return back()->with('error', 'O usuario master nao pode ser desativado.');
        }

        $userService->toggleStatus($user, $request);

        return back()->with('status', 'Status atualizado. Sessoes ativas foram invalidadas quando necessario.');
    }

    public function activate(Request $request, User $user, UserAdministrationService $userAdministrationService): RedirectResponse
    {
        $this->authorize('activate', $user);

        $userAdministrationService->activate($user, $request);

        return back()->with('status', 'Usuário ativado com sucesso.');
    }

    public function deactivate(Request $request, User $user, UserAdministrationService $userAdministrationService): RedirectResponse
    {
        $this->authorize('deactivate', $user);

        $userAdministrationService->deactivate($user, $request);

        return back()->with('status', 'Usuário desativado e sessões encerradas com segurança.');
    }

    public function forceLogout(Request $request, User $user, UserAdministrationService $userAdministrationService): RedirectResponse
    {
        $this->authorize('forceLogout', $user);

        $count = $userAdministrationService->forceLogout($user, $request);

        return back()->with('status', "Sessões encerradas com sucesso. Total encerrado: {$count}.");
    }

    public function resetPassword(Request $request, User $user, UserAdministrationService $userAdministrationService): RedirectResponse
    {
        $this->authorize('resetPassword', $user);

        $temporaryPassword = $userAdministrationService->resetPassword($user, $request);

        return back()->with('status', "Senha temporária gerada com segurança: {$temporaryPassword}");
    }

    private function availableRoles()
    {
        return Role::query()
            ->when(! auth()->user()?->isMaster(), fn ($query) => $query->where('name', '!=', 'master'))
            ->orderBy('label')
            ->get();
    }
}
