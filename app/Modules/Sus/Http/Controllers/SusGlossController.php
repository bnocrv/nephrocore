<?php

namespace App\Modules\Sus\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sus\Http\Requests\ResolveSusGlossRequest;
use App\Modules\Sus\Models\SusGloss;
use App\Modules\Sus\Services\SusGlossService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SusGlossController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('sus_glosses.view'), 403);

        return view('pages.sus.glosses.index', ['glosses' => SusGloss::query()->forCurrentUnit()->latest('detected_at')->paginate()]);
    }

    public function show(Request $r, SusGloss $gloss): View
    {
        abort_unless($r->user()->can('view', $gloss), 403);

        return view('pages.sus.glosses.show', ['gloss' => $gloss->load(['patient', 'billingItem.billing'])]);
    }

    public function resolve(ResolveSusGlossRequest $r, SusGloss $gloss, SusGlossService $service): RedirectResponse
    {
        abort_unless($r->user()->can('resolve', $gloss), 403);
        $service->resolve($gloss, $r->user(), $r->string('resolution'), $r);

        return back()->with('status', 'Glosa resolvida.');
    }
}
