<?php

namespace App\Http\Controllers\Admin\Clinical;

use App\Http\Controllers\Admin\Concerns\RendersModulePlaceholder;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ExamController extends Controller
{
    use RendersModulePlaceholder;

    public function index(): View
    {
        return $this->renderModule('Exames', 'Solicitacoes, resultados e dados estruturados de exames.');
    }
}
