<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Http\Requests\StoreProfessionalShiftTypeRequest;
use App\Modules\Administration\Models\ProfessionalShiftType;
use App\Modules\Administration\Models\Unit;
use App\Modules\Administration\Services\ProfessionalShiftTypeService;

class ProfessionalShiftTypeController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', ProfessionalShiftType::class);

        return view('pages.administration.shift-types.index', ['shiftTypes' => ProfessionalShiftType::query()->forCurrentUnit()->get(), 'units' => Unit::query()->active()->get()]);
    }

    public function store(StoreProfessionalShiftTypeRequest $r, ProfessionalShiftTypeService $s)
    {
        $this->authorize('create', ProfessionalShiftType::class);
        $s->create($r->validated() + ['active' => $r->boolean('active', true)], $r->user());

        return back();
    }

    public function update(StoreProfessionalShiftTypeRequest $r, ProfessionalShiftType $shiftType, ProfessionalShiftTypeService $s)
    {
        $this->authorize('update', $shiftType);
        $s->update($shiftType, $r->validated() + ['active' => $r->boolean('active')], $r->user());

        return back();
    }
}
