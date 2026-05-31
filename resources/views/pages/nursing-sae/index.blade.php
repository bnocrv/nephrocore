<x-layouts.app title="SAE" active="nursing_sae">
    <div class="space-y-6"><header><h1 class="text-2xl font-semibold text-slate-950">Registros SAE</h1></header><x-ui.card><div class="divide-y divide-slate-100">@foreach($records as $record)<a class="flex justify-between py-3" href="{{ route('nursing-sae.show',$record) }}"><span>{{ $record->patient?->display_name }} · {{ $record->opened_at?->format('d/m/Y H:i') }}</span><x-nursing-sae.nursing-sae-status-badge :status="$record->status"/></a>@endforeach</div></x-ui.card>{{ $records->links() }}</div>
</x-layouts.app>
