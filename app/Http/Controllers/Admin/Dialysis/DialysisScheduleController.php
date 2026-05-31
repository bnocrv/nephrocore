<?php

namespace App\Http\Controllers\Admin\Dialysis;

use App\Http\Controllers\Admin\Concerns\RendersModulePlaceholder;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DialysisScheduleController extends Controller
{
    use RendersModulePlaceholder;

    public function index(): View
    {
        return $this->renderModule('Agenda de Dialise', 'Agendamentos por paciente, unidade, sala e horario.');
    }
}
