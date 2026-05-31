@props(['application'])
@if($application)
    <x-ui.card>
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase text-slate-500">Snapshot aplicado</p>
                <h3 class="font-semibold text-slate-950">{{ $application->prescription_snapshot['prescription_number'] ?? 'Prescrição' }} · v{{ $application->prescription_snapshot['version'] ?? '-' }}</h3>
                <p class="text-sm text-slate-600">{{ $application->display_status }} em {{ $application->applied_at?->format('d/m/Y H:i') }}</p>
            </div>
            @if($application->has_overrides)<x-ui.badge variant="warning">Override</x-ui.badge>@endif
        </div>
        @if($application->override_reason)<p class="mt-3 text-sm text-amber-800">{{ $application->override_reason }}</p>@endif
    </x-ui.card>
@else
    <x-ui.card><p class="text-sm font-semibold text-amber-700">Sessão sem prescrição dialítica aplicada.</p></x-ui.card>
@endif
