<?php

namespace App\Modules\Scheduling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Scheduling\Http\Requests\EvaluateSchedulingRequest;
use App\Modules\Scheduling\Services\SchedulingEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SchedulingEngineController extends Controller
{
    public function form(): View
    {
        return view('pages.scheduling.evaluate', ['result' => null]);
    }

    public function evaluate(EvaluateSchedulingRequest $request, SchedulingEngineService $engine): View|RedirectResponse
    {
        $data = $request->validated();
        $contextType = $data['context_type'];
        unset($data['context_type']);
        $result = $engine->evaluate($contextType, $data, $request->user());

        return view('pages.scheduling.evaluate', ['result' => $result]);
    }
}
