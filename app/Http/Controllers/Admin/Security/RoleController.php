<?php

namespace App\Http\Controllers\Admin\Security;

use App\Http\Controllers\Controller;
use App\Models\Security\Role;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.security.roles.index', [
            'roles' => Role::query()->with(['permissions' => fn ($query) => $query->orderBy('module')->orderBy('name')])->withCount(['users', 'permissions'])->orderBy('name')->get(),
        ]);
    }
}
