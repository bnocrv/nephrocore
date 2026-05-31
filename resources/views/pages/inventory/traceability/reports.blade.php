<x-layouts.app title="Relatórios de rastreabilidade" active="inventory">
    <section class="space-y-4">
        <h1 class="text-xl font-bold">Relatórios de rastreabilidade</h1>
        <form class="grid gap-3 border border-slate-200 bg-white p-3 md:grid-cols-4" method="POST" action="{{ route('inventory.traceability.reports.generate') }}">
            @csrf
            <select class="rounded border-slate-300" name="report_type"><option value="batch_full_trace">Lote completo</option><option value="patient_exposure">Exposição paciente</option><option value="recall_report">Recall</option><option value="location_trace">Localização</option><option value="consumption_trace">Consumo</option></select>
            <input class="rounded border-slate-300" name="batch_id" placeholder="ID lote">
            <input class="rounded border-slate-300" name="recall_id" placeholder="ID recall">
            <button class="rounded bg-slate-900 px-3 py-2 text-sm font-semibold text-white">Gerar</button>
        </form>
        <div class="grid gap-3 md:grid-cols-2">
            @forelse($reports as $report)<x-inventory.batch-trace-report-card :report="$report" />@empty<p class="text-sm text-slate-500">Nenhum relatório gerado.</p>@endforelse
        </div>
        {{ $reports->links() }}
    </section>
</x-layouts.app>
