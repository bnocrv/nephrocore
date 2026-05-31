@props(['events'])

<aside class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm" data-critical-panel>
    <div class="flex items-center justify-between gap-3">
        <h2 class="font-bold text-slate-950">Eventos críticos</h2>
        <x-ui.icon name="alert-triangle" size="18" class="text-red-600" />
    </div>
    <div class="mt-4 space-y-3" data-critical-list>
        @forelse($events as $event)
            <div class="rounded-md border border-red-100 bg-red-50/60 p-3">
                <p class="text-xs font-bold uppercase text-red-700">{{ $event['severity_label'] }} · {{ $event['type'] }}</p>
                <p class="mt-1 font-semibold text-slate-950">{{ $event['title'] }}</p>
                <p class="mt-1 text-xs text-slate-600">{{ $event['patient'] }} · sessão {{ $event['session'] }}</p>
                @if($event['requires_medical_review'])<p class="mt-2 text-xs font-bold text-red-700">Revisão médica pendente</p>@endif
            </div>
        @empty
            <p class="text-sm text-slate-500">Nenhum evento crítico aberto no filtro atual.</p>
        @endforelse
    </div>
</aside>
