<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Http\Requests\StoreDialysisSectorRequest;
use App\Modules\Dialysis\Http\Requests\UpdateDialysisSectorRequest;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Services\DialysisFacilitySearchService;
use App\Modules\Dialysis\Services\DialysisSectorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisSectorController extends Controller
{
    public function index(Request $request, DialysisFacilitySearchService $search): View
    {
        $this->authorize('viewAny', DialysisSector::class);

        return view('pages.dialysis.sectors.index', ['sectors' => $search->sectors($request->all()), 'types' => DialysisSectorType::cases()]);
    }

    public function create(): View
    {
        $this->authorize('create', DialysisSector::class);

        return view('pages.dialysis.sectors.create', ['sector' => new DialysisSector, 'types' => DialysisSectorType::cases()]);
    }

    public function store(StoreDialysisSectorRequest $request, DialysisSectorService $service): RedirectResponse
    {
        $sector = $service->create($this->normalize($request->validated()), $request->user(), $request);

        return redirect()->route('dialysis.sectors.show', $sector)->with('success', 'Setor criado.');
    }

    public function show(DialysisSector $sector): View
    {
        $this->authorize('view', $sector);

        return view('pages.dialysis.sectors.show', ['sector' => $sector->load('rooms', 'stations')]);
    }

    public function edit(DialysisSector $sector): View
    {
        $this->authorize('update', $sector);

        return view('pages.dialysis.sectors.edit', ['sector' => $sector, 'types' => DialysisSectorType::cases()]);
    }

    public function update(UpdateDialysisSectorRequest $request, DialysisSector $sector, DialysisSectorService $service): RedirectResponse
    {
        $service->update($sector, $this->normalize($request->validated()), $request->user(), $request);

        return redirect()->route('dialysis.sectors.show', $sector)->with('success', 'Setor atualizado.');
    }

    private function normalize(array $data): array
    {
        $data['active'] = (bool) ($data['active'] ?? false);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
