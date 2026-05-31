<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Admin\Concerns\RendersModulePlaceholder;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class BillingGuideController extends Controller
{
    use RendersModulePlaceholder;

    public function index(): View
    {
        return $this->renderModule('Guias', 'Guias de atendimento e faturamento por convenio.');
    }
}
