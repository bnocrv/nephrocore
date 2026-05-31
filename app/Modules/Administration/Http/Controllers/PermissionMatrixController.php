<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Security\Permission;
use App\Models\Security\Role;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\View\View;

class PermissionMatrixController extends Controller
{
    public function __invoke(AuditLogger $auditLogger): View
    {
        abort_unless(auth()->user()?->hasPermission('permissions.manage'), 403);

        $auditLogger->success('rbac.permission_matrix_viewed', auth()->user(), [], request());

        return view('pages.administration.permissions.index', [
            'roles' => Role::query()->with('permissions')->orderBy('label')->get(),
            'permissions' => Permission::query()
                ->orderBy('module')
                ->orderBy('sort_order')
                ->get()
                ->groupBy('module'),
        ]);
    }
}
