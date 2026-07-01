<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Http\Requests\ResolveHemodialysisIncidentRequest;
use App\Modules\Dialysis\Http\Requests\StoreHemodialysisIncidentRequest;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use App\Modules\Dialysis\Services\HemodialysisSessionIncidentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HemodialysisSessionIncidentController extends Controller
{
    public function store(StoreHemodialysisIncidentRequest $request, HemodialysisSession $session, HemodialysisSessionIncidentService $service): RedirectResponse
    {
        $service->create($session, $request->validated(), $request->user(), $request);

        return back()->with('warning', 'Intercorrência registrada.');
    }

    public function resolve(ResolveHemodialysisIncidentRequest $request, HemodialysisSession $session, HemodialysisSessionIncident $incident, HemodialysisSessionIncidentService $service): RedirectResponse
    {
        abort_unless($incident->hemodialysis_session_id === $session->id, 404);
        $service->resolve($incident, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Intercorrência resolvida.');
    }

    public function requestReview(Request $request, HemodialysisSession $session, HemodialysisSessionIncident $incident, HemodialysisSessionIncidentService $service): RedirectResponse
    {
        abort_unless($incident->hemodialysis_session_id === $session->id, 404);
        $this->authorize('review', $incident);
        $service->requestReview($incident, $request->user(), $request);

        return back()->with('warning', 'Revisão médica solicitada.');
    }
}
