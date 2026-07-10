<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Http\Requests\StoreDialysisStationRequest;
use App\Modules\Dialysis\Http\Requests\UpdateDialysisStationRequest;
use App\Modules\Dialysis\Http\Requests\UpdateDialysisStationStatusRequest;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Services\DialysisFacilitySearchService;
use App\Modules\Dialysis\Services\DialysisStationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisStationController extends Controller
{
    public function index(Request $request, DialysisFacilitySearchService $search): View
    {
        $this->authorize('viewAny', DialysisStation::class);

        return view('pages.dialysis.stations.index', ['stations' => $search->stations($request->all()), 'rooms' => DialysisRoom::query()->forCurrentUnit()->orderBy('name')->get(), 'statuses' => DialysisStationStatus::cases()]);
    }

    public function create(): View
    {
        $this->authorize('create', DialysisStation::class);

        return view('pages.dialysis.stations.create', $this->form(new DialysisStation));
    }

    public function store(StoreDialysisStationRequest $request, DialysisStationService $service): RedirectResponse
    {
        $station = $service->create($this->normalize($request->validated()), $request->user(), $request);

        return redirect()->route('dialysis.stations.show', $station)->with('success', 'Posição criada.');
    }

    public function show(DialysisStation $station): View
    {
        $this->authorize('view', $station);

        return view('pages.dialysis.stations.show', ['station' => $station->load('room', 'sector')]);
    }

    public function edit(DialysisStation $station): View
    {
        $this->authorize('update', $station);

        return view('pages.dialysis.stations.edit', $this->form($station));
    }

    public function update(UpdateDialysisStationRequest $request, DialysisStation $station, DialysisStationService $service): RedirectResponse
    {
        $service->update($station, $this->normalize($request->validated()), $request->user(), $request);

        return redirect()->route('dialysis.stations.show', $station)->with('success', 'Posição atualizada.');
    }

    public function status(UpdateDialysisStationStatusRequest $request, DialysisStation $station, DialysisStationService $service): RedirectResponse
    {
        $service->changeStatus($station, $request->validated('status'), $request->user(), $request);

        return back()->with('success', 'Status atualizado.');
    }

    public function block(Request $request, DialysisStation $station, DialysisStationService $service): RedirectResponse
    {
        $this->authorize('changeStatus', $station);
        $service->block($station, $request->user(), $request);

        return back()->with('warning', 'Posição bloqueada.');
    }

    public function unblock(Request $request, DialysisStation $station, DialysisStationService $service): RedirectResponse
    {
        $this->authorize('changeStatus', $station);
        $service->unblock($station, $request->user(), $request);

        return back()->with('success', 'Posição desbloqueada.');
    }

    public function maintenance(Request $request, DialysisStation $station, DialysisStationService $service): RedirectResponse
    {
        $this->authorize('changeStatus', $station);
        $service->maintenance($station, $request->user(), $request);

        return back()->with('warning', 'Posição em manutenção.');
    }

    public function available(Request $request, DialysisStation $station, DialysisStationService $service): RedirectResponse
    {
        $this->authorize('changeStatus', $station);
        $service->available($station, $request->user(), $request);

        return back()->with('success', 'Posição disponível.');
    }

    private function form(DialysisStation $station): array
    {
        return ['station' => $station, 'rooms' => DialysisRoom::query()->forCurrentUnit()->active()->orderBy('name')->get(), 'sectors' => DialysisSector::query()->forCurrentUnit()->active()->orderBy('name')->get(), 'types' => DialysisStationType::cases(), 'statuses' => DialysisStationStatus::cases()];
    }

    private function normalize(array $data): array
    {
        foreach (['active', 'available', 'isolation_capable', 'emergency_capable', 'has_oxygen', 'has_vacuum', 'has_water_point', 'has_power_backup'] as $field) {
            $data[$field] = (bool) ($data[$field] ?? false);
        }

        return $data;
    }
}
