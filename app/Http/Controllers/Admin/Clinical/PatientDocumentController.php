<?php

namespace App\Http\Controllers\Admin\Clinical;

use App\Http\Controllers\Admin\Concerns\RendersModulePlaceholder;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PatientDocumentController extends Controller
{
    use RendersModulePlaceholder;

    public function index(): View
    {
        return $this->renderModule('Documentos do Paciente', 'Arquivos clinicos e administrativos ligados ao prontuario.');
    }
}
