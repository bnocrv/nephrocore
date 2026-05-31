<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Security\SecurityOverviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityOverviewController extends Controller
{
    public function __invoke(Request $request, SecurityOverviewService $securityOverviewService): View
    {
        abort_unless($request->user()?->hasPermission('security.view'), 403);

        return view('pages.administration.security.index', $securityOverviewService->overview());
    }
}
