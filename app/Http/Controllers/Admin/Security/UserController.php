<?php

namespace App\Http\Controllers\Admin\Security;

use App\Http\Controllers\Controller;
use App\Http\Requests\Security\StoreUserRequest;
use App\Http\Requests\Security\UpdateUserRequest;
use App\Models\Security\Role;
use App\Models\User;
use App\Services\Security\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles')
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.security.users.index', [
            'users' => $users,
            'search' => $request->string('search')->toString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.security.users.create', [
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request, UserService $userService): RedirectResponse
    {
        $userService->create($request->validated(), $request);

        return redirect()->route('admin.security.users.index')->with('status', 'Usuario criado com troca obrigatoria de senha.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.security.users.edit', [
            'user' => $user,
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UserService $userService): RedirectResponse
    {
        $this->authorize('update', $user);

        $userService->update($user, $request->validated(), $request);

        return redirect()->route('admin.security.users.index')->with('status', 'Usuario atualizado.');
    }

    public function toggleStatus(Request $request, User $user, UserService $userService): RedirectResponse
    {
        $this->authorize('toggle', $user);

        $userService->toggleStatus($user, $request);

        return back()->with('status', 'Status do usuario atualizado.');
    }
}
