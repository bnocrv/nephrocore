<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Base\Patient;
use App\Models\Clinical\ClinicalAlert;
use App\Models\Clinical\Exam;
use App\Models\Dialysis\DialysisSchedule;
use App\Models\Dialysis\DialysisSession;
use App\Models\Finance\AccountReceivable;
use App\Models\Inventory\Product;
use App\Models\Inventory\StockBatch;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $monthRevenue = AccountReceivable::query()
            ->whereMonth('due_date', now()->month)
            ->whereYear('due_date', now()->year)
            ->sum('amount');

        $criticalProductIds = Product::query()
            ->withSum('batches as current_stock', 'current_quantity')
            ->get()
            ->filter(fn (Product $product): bool => (float) ($product->current_stock ?? 0) <= (float) $product->minimum_stock)
            ->pluck('id');

        return view('dashboard.index', [
            'summaryCards' => [
                ['label' => 'Pacientes ativos', 'value' => Patient::query()->active()->count(), 'hint' => 'Pacientes em acompanhamento longitudinal.', 'tone' => 'teal'],
                ['label' => 'Sessoes hoje', 'value' => DialysisSchedule::query()->whereDate('scheduled_start_at', today())->count(), 'hint' => 'Agenda operacional da dialise no dia.', 'tone' => 'blue'],
                ['label' => 'Em andamento', 'value' => DialysisSession::query()->where('status', 'in_progress')->count(), 'hint' => 'Sessoes abertas neste momento.', 'tone' => 'blue'],
                ['label' => 'Exames pendentes', 'value' => Exam::query()->whereIn('status', ['requested', 'collected'])->count(), 'hint' => 'Resultados e solicitacoes aguardando revisao.', 'tone' => 'amber'],
                ['label' => 'Alertas criticos', 'value' => ClinicalAlert::query()->active()->where('severity', 'critical')->count(), 'hint' => 'Alertas clinicos de alta prioridade.', 'tone' => 'red'],
                ['label' => 'Estoque critico', 'value' => $criticalProductIds->count(), 'hint' => 'Itens abaixo do ponto minimo definido.', 'tone' => 'red'],
                ['label' => 'Faturamento mes', 'value' => 'R$ '.number_format((float) $monthRevenue, 2, ',', '.'), 'hint' => 'Recebiveis previstos na competencia.', 'tone' => 'emerald'],
                ['label' => 'Usuarios ativos', 'value' => User::query()->where('is_active', true)->count(), 'hint' => 'Acessos habilitados no sistema.', 'tone' => 'slate'],
            ],
            'upcomingSessions' => DialysisSchedule::query()
                ->with(['patient', 'unit', 'room'])
                ->where('scheduled_start_at', '>=', now()->startOfDay())
                ->orderBy('scheduled_start_at')
                ->limit(6)
                ->get(),
            'clinicalAlerts' => ClinicalAlert::query()
                ->with('patient')
                ->active()
                ->latest()
                ->limit(5)
                ->get(),
            'criticalProducts' => Product::query()
                ->whereIn('id', $criticalProductIds)
                ->withSum('batches as current_stock', 'current_quantity')
                ->limit(5)
                ->get(),
            'expiringBatches' => StockBatch::query()
                ->with(['product', 'supplier'])
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [today(), today()->addDays(45)])
                ->orderBy('expires_at')
                ->limit(5)
                ->get(),
            'financeSummary' => [
                'open_receivables' => AccountReceivable::query()->where('status', 'open')->sum('amount'),
                'overdue_receivables' => AccountReceivable::query()->where('status', 'open')->whereDate('due_date', '<', today())->sum('amount'),
                'received_month' => AccountReceivable::query()->where('status', 'received')->whereMonth('received_at', now()->month)->sum('amount'),
            ],
        ]);
    }
}
