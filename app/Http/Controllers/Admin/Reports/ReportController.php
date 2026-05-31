<?php

namespace App\Http\Controllers\Admin\Reports;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function administrative(): View
    {
        return $this->render('Relatórios Administrativos');
    }

    public function clinical(): View
    {
        return $this->render('Relatórios Clínicos');
    }

    public function financial(): View
    {
        return $this->render('Relatórios Financeiros');
    }

    private function render(string $title): View
    {
        return view('reports.index', [
            'title' => $title,
            'reports' => [
                ['Relatório clínico', 'Indicadores assistenciais, alertas e evoluções por período.'],
                ['Relatório de sessões', 'Produtividade da diálise, status e intercorrências.'],
                ['Relatório financeiro', 'Receitas, vencidos, glosas e competência.'],
                ['Relatório de estoque', 'Saldos, validade, consumo e itens críticos.'],
                ['Relatório de pacientes', 'Perfil epidemiológico e fases de tratamento.'],
                ['Relatório de auditoria', 'Eventos sensíveis e trilha de alterações.'],
                ['Relatório regulatório', 'Base para indicadores operacionais e conformidade.'],
            ],
        ]);
    }
}
