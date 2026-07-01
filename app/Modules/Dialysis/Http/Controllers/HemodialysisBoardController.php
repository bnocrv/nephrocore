<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\HemodialysisSessionSummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisBoardController extends Controller
{
    public function __invoke(Request $request, HemodialysisSessionSummaryService $summary): View
    {
        $this->authorize('viewAny', HemodialysisSession::class);

        return view('pages.dialysis.sessions.board', ['summary' => $summary->summary($request->string('date')->toString() ?: null), 'rooms' => $summary->board($request->string('date')->toString() ?: null)]);
    }
}
