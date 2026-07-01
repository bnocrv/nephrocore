<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Http\Requests\StoreDialysisRoomRequest;
use App\Modules\Dialysis\Http\Requests\UpdateDialysisRoomRequest;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Services\DialysisFacilitySearchService;
use App\Modules\Dialysis\Services\DialysisRoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisRoomController extends Controller
{
    public function index(Request $request, DialysisFacilitySearchService $search): View
    {
        $this->authorize('viewAny', DialysisRoom::class);

        return view('pages.dialysis.rooms.index', ['rooms' => $search->rooms($request->all()), 'types' => DialysisRoomType::cases(), 'statuses' => DialysisRoomStatus::cases()]);
    }

    public function create(): View
    {
        $this->authorize('create', DialysisRoom::class);

        return view('pages.dialysis.rooms.create', $this->form(new DialysisRoom));
    }

    public function store(StoreDialysisRoomRequest $request, DialysisRoomService $service): RedirectResponse
    {
        $room = $service->create($this->normalize($request->validated()), $request->user(), $request);

        return redirect()->route('dialysis.rooms.show', $room)->with('success', 'Sala criada.');
    }

    public function show(DialysisRoom $room): View
    {
        $this->authorize('view', $room);

        return view('pages.dialysis.rooms.show', ['room' => $room->load('sector', 'stations')]);
    }

    public function edit(DialysisRoom $room): View
    {
        $this->authorize('update', $room);

        return view('pages.dialysis.rooms.edit', $this->form($room));
    }

    public function update(UpdateDialysisRoomRequest $request, DialysisRoom $room, DialysisRoomService $service): RedirectResponse
    {
        $service->update($room, $this->normalize($request->validated()), $request->user(), $request);

        return redirect()->route('dialysis.rooms.show', $room)->with('success', 'Sala atualizada.');
    }

    private function form(DialysisRoom $room): array
    {
        return ['room' => $room, 'sectors' => DialysisSector::query()->forCurrentUnit()->active()->orderBy('name')->get(), 'types' => DialysisRoomType::cases(), 'statuses' => DialysisRoomStatus::cases()];
    }

    private function normalize(array $data): array
    {
        $data['active'] = (bool) ($data['active'] ?? false);
        $data['capacity'] = (int) ($data['capacity'] ?? 0);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
