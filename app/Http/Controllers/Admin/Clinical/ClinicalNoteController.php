<?php

namespace App\Http\Controllers\Admin\Clinical;

use App\Http\Controllers\Admin\Concerns\RendersModulePlaceholder;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ClinicalNoteController extends Controller
{
    use RendersModulePlaceholder;

    public function index(): View
    {
        return $this->renderModule('Evolucoes', 'Evolucoes medicas, de enfermagem e multidisciplinares.');
    }
}
