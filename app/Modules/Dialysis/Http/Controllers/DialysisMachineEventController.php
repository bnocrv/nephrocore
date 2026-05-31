<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Enums\DialysisMachineEventSeverity;
use App\Modules\Dialysis\Enums\DialysisMachineEventStatus;
use App\Modules\Dialysis\Enums\DialysisMachineEventType;
use App\Modules\Dialysis\Http\Requests\ResolveDialysisMachineEventRequest;
use App\Modules\Dialysis\Http\Requests\StoreDialysisMachineEventRequest;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisMachineEvent;
use App\Modules\Dialysis\Services\DialysisMachineEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DialysisMachineEventController extends Controller
{
    public function index(DialysisMachine $machine): View
    {
        $this->authorize('view', $machine);

        return view('pages.dialysis.machines.events.index', [
            'machine' => $machine->load(['room', 'station']),
            'events' => $machine->events()->with(['performedBy'])->latest('occurred_at')->paginate(20),
        ]);
    }

    public function create(DialysisMachine $machine): View
    {
        $this->authorize('create', [DialysisMachineEvent::class, $machine]);

        return view('pages.dialysis.machines.events.create', [
            'machine' => $machine,
            'types' => DialysisMachineEventType::cases(),
            'severities' => DialysisMachineEventSeverity::cases(),
            'statuses' => DialysisMachineEventStatus::cases(),
        ]);
    }

    public function store(StoreDialysisMachineEventRequest $request, DialysisMachine $machine, DialysisMachineEventService $service): RedirectResponse
    {
        $event = $service->create($machine, $request->validated(), $request->user(), $request);

        return redirect()->route('dialysis.machines.events.show', [$machine, $event])->with('success', 'Evento técnico registrado.');
    }

    public function show(DialysisMachine $machine, DialysisMachineEvent $event): View
    {
        abort_unless((int) $event->machine_id === (int) $machine->id, 404);
        $this->authorize('view', $event);

        return view('pages.dialysis.machines.events.show', ['machine' => $machine, 'event' => $event->load(['performedBy', 'createdBy'])]);
    }

    public function resolve(ResolveDialysisMachineEventRequest $request, DialysisMachine $machine, DialysisMachineEvent $event, DialysisMachineEventService $service): RedirectResponse
    {
        abort_unless((int) $event->machine_id === (int) $machine->id, 404);
        $service->resolve($event, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Evento técnico resolvido.');
    }
}
