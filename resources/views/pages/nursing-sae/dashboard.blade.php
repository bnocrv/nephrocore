<x-layouts.app title="Dashboard SAE" active="nursing_sae">
    <div class="space-y-6"><header><h1 class="text-2xl font-semibold text-slate-950">SAE Enterprise</h1><p class="text-sm text-slate-500">Operação de enfermagem integrada à hemodiálise.</p></header>
        <div class="grid gap-4 md:grid-cols-4">@foreach(['open_records'=>'SAEs abertas','pending_records'=>'SAEs pendentes','pending_prescriptions'=>'Prescrições pendentes','delayed_checks'=>'Checagens atrasadas','high_risks'=>'Riscos altos','critical_risks'=>'Riscos críticos','shift_evolutions'=>'Evoluções no turno','overdue_plans'=>'Planos vencidos'] as $key=>$label)<x-nursing-sae.nursing-sae-kpi-card :label="$label" :value="$metrics[$key] ?? 0"/>@endforeach</div>
        <x-ui.card title="SAEs recentes"><div class="space-y-3">@foreach($recentRecords as $record)<div class="flex justify-between rounded-lg border border-slate-200 p-3"><div><strong>{{ $record->patient?->display_name }}</strong><p class="text-sm text-slate-500">{{ $record->session?->session_number ?? 'Sem sessão HD' }}</p></div><x-nursing-sae.nursing-sae-status-badge :status="$record->status"/></div>@endforeach</div></x-ui.card>
    </div>
</x-layouts.app>
