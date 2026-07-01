<?php

namespace App\Modules\Sus\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sus\Models\SusBpa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SusBpaController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('sus_bpas.view'), 403);

        return view('pages.sus.bpas.index', ['bpas' => SusBpa::query()->forCurrentUnit()->latest()->paginate()]);
    }

    public function show(Request $r, SusBpa $bpa): View
    {
        abort_unless($r->user()->hasPermission('sus_bpas.view') && (int) $bpa->unit_id === (int) session('current_unit_id'), 403);

        return view('pages.sus.bpas.show', ['bpa' => $bpa->load(['competency', 'items.patient'])]);
    }
}
