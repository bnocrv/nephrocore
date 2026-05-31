<?php

namespace App\Http\Controllers\Admin\Clinical;

use App\Http\Controllers\Admin\Concerns\RendersModulePlaceholder;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PrescriptionController extends Controller
{
    use RendersModulePlaceholder;

    public function index(): View
    {
        return $this->renderModule('Prescricoes', 'Prescricoes clinicas vinculadas a pacientes e medicos.');
    }
}
