<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Enums\DialysisMachineProtocol;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Http\Requests\MoveDialysisMachineRequest;
use App\Modules\Dialysis\Http\Requests\StoreDialysisMachineRequest;
use App\Modules\Dialysis\Http\Requests\UpdateDialysisMachineRequest;
use App\Modules\Dialysis\Http\Requests\UpdateDialysisMachineStatusRequest;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Services\DialysisMachineAvailabilityService;
use App\Modules\Dialysis\Services\DialysisMachineMaintenanceService;
use App\Modules\Dialysis\Services\DialysisMachineSearchService;
use App\Modules\Dialysis\Services\DialysisMachineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisMachineController extends Controller
{
    public function index(Request $request, DialysisMachineSearchService $search, DialysisMachineMaintenanceService $maintenance): View
    {
        $this->authorize('viewAny', DialysisMachine::class);

        return view('pages.dialysis.machines.index', [
            'machines' => $search->machines($request->all()),
            'summary' => $maintenance->summary(),
            'statuses' => DialysisMachineStatus::cases(),
            'rooms' => DialysisRoom::query()->forCurrentUnit()->orderBy('name')->get(),
            'manufacturers' => DialysisMachine::query()->forCurrentUnit()->select('manufacturer')->distinct()->orderBy('manufacturer')->pluck('manufacturer'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', DialysisMachine::class);

        return view('pages.dialysis.machines.create', $this->form(new DialysisMachine(['status' => DialysisMachineStatus::Available->value, 'active' => true, 'available' => true])));
    }

    public function store(StoreDialysisMachineRequest $request, DialysisMachineService $service): RedirectResponse
    {
        $machine = $service->create($this->normalize($request->validated()), $request->user(), $request);

        return redirect()->route('dialysis.machines.show', $machine)->with('success', 'Máquina cadastrada.');
    }

    public function show(Request $request, DialysisMachine $machine, AuditLogger $audit): View
    {
        $this->authorize('view', $machine);
        $audit->info('dialysis_machine.viewed', $machine, ['machine_id' => $machine->id, 'unit_id' => $machine->unit_id, 'room_id' => $machine->room_id, 'station_id' => $machine->station_id], $request);

        return view('pages.dialysis.machines.show', ['machine' => $machine->load(['sector', 'room', 'station', 'events' => fn ($query) => $query->latest('occurred_at')->limit(8)])]);
    }

    public function edit(DialysisMachine $machine): View
    {
        $this->authorize('update', $machine);

        return view('pages.dialysis.machines.edit', $this->form($machine));
    }

    public function update(UpdateDialysisMachineRequest $request, DialysisMachine $machine, DialysisMachineService $service): RedirectResponse
    {
        $service->update($machine, $this->normalize($request->validated()), $request->user(), $request);

        return redirect()->route('dialysis.machines.show', $machine)->with('success', 'Máquina atualizada.');
    }

    public function status(UpdateDialysisMachineStatusRequest $request, DialysisMachine $machine, DialysisMachineAvailabilityService $availability): RedirectResponse
    {
        $availability->changeStatus($machine, $request->validated('status'), $request->user(), $request, $request->validated('block_reason'));

        return back()->with('success', 'Status da máquina atualizado.');
    }

    public function block(Request $request, DialysisMachine $machine, DialysisMachineAvailabilityService $availability): RedirectResponse
    {
        $this->authorize('block', $machine);
        $availability->block($machine, $request->user(), $request, $request->string('block_reason')->toString() ?: null);

        return back()->with('warning', 'Máquina bloqueada.');
    }

    public function unblock(Request $request, DialysisMachine $machine, DialysisMachineAvailabilityService $availability): RedirectResponse
    {
        $this->authorize('block', $machine);
        $availability->unblock($machine, $request->user(), $request);

        return back()->with('success', 'Máquina desbloqueada.');
    }

    public function move(MoveDialysisMachineRequest $request, DialysisMachine $machine, DialysisMachineService $service): RedirectResponse
    {
        $service->move($machine, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Máquina movimentada.');
    }

    public function retire(Request $request, DialysisMachine $machine, DialysisMachineService $service): RedirectResponse
    {
        $this->authorize('retire', $machine);
        $service->retire($machine, $request->user(), $request);

        return redirect()->route('dialysis.machines.show', $machine)->with('warning', 'Máquina aposentada.');
    }

    private function form(DialysisMachine $machine): array
    {
        return [
            'machine' => $machine,
            'sectors' => DialysisSector::query()->forCurrentUnit()->active()->orderBy('name')->get(),
            'rooms' => DialysisRoom::query()->forCurrentUnit()->active()->orderBy('name')->get(),
            'stations' => DialysisStation::query()->with('room')->forCurrentUnit()->active()->orderBy('code')->get(),
            'statuses' => DialysisMachineStatus::cases(),
            'protocols' => DialysisMachineProtocol::cases(),
        ];
    }

    private function normalize(array $data): array
    {
        foreach (['active', 'available', 'blocked', 'supports_tdms'] as $field) {
            $data[$field] = (bool) ($data[$field] ?? false);
        }

        return $data;
    }
}
