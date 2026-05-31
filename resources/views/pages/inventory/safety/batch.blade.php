<x-layouts.app title="Safety do lote" active="inventory" :breadcrumbs="[['label' => 'Estoque'], ['label' => 'Lote'], ['label' => 'Safety']]">
    <div class="space-y-5"><x-inventory.batch-safety-panel :batch="$batch" /><section class="rounded border border-slate-200 bg-slate-50 p-4"><h2 class="mb-3 text-sm font-bold">Trilha</h2><x-inventory.batch-trace-timeline :events="$batch->traceEvents" /></section></div>
</x-layouts.app>
