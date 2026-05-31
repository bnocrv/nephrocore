<?php

namespace App\Http\Controllers\Admin\Clinical;

use App\Http\Controllers\Admin\Concerns\RendersModulePlaceholder;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class MedicalRecordController extends Controller
{
    use RendersModulePlaceholder;

    public function index(): View
    {
        return $this->renderModule('Prontuarios', 'Nucleo clinico do paciente com evolucoes, exames e documentos.');
    }
}
