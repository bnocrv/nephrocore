<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Admin\Concerns\RendersModulePlaceholder;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccountPayableController extends Controller
{
    use RendersModulePlaceholder;

    public function index(): View
    {
        return $this->renderModule('Contas a Pagar', 'Compromissos financeiros com fornecedores e despesas operacionais.');
    }
}
