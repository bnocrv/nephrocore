<?php

namespace App\Modules\MedicalAppointments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentBlockType;
use App\Modules\MedicalAppointments\Http\Requests\StoreMedicalAppointmentBlockRequest;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentBlock;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentScheduleService;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MedicalAppointmentBlockController extends Controller
{
    public function index(MedicalAppointmentSearchService $search): View
    {
        return view('pages.clinical.appointment-blocks.index', ['blocks' => $search->blocks(), 'professionals' => User::query()->active()->orderBy('first_name')->orderBy('last_name')->get(), 'types' => MedicalAppointmentBlockType::cases()]);
    }

    public function store(StoreMedicalAppointmentBlockRequest $request, MedicalAppointmentScheduleService $service): RedirectResponse
    {
        $service->createBlock($request->validated() + ['unit_id' => $request->validated('unit_id') ?: session('current_unit_id')], $request->user());

        return back()->with('success', 'Bloqueio de agenda criado.');
    }

    public function update(StoreMedicalAppointmentBlockRequest $request, MedicalAppointmentBlock $block, MedicalAppointmentScheduleService $service): RedirectResponse
    {
        $service->updateBlock($block, $request->validated(), $request->user());

        return back()->with('success', 'Bloqueio atualizado.');
    }
}
