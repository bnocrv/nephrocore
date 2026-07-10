<x-layouts.app title="Lotes de estoque" active="inventory">
    <x-slot:actions>
        <x-ui.button :href="route('inventory.batches.create')" icon="plus">Novo lote</x-ui.button>
    </x-slot:actions>

    <div class="space-y-2">
        @foreach ($batches as $batch)
            <a href="{{ route('inventory.batches.show', $batch) }}" class="block rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
                <strong>{{ $batch->item?->name }}</strong>
                <span class="text-slate-500">· {{ $batch->batch_number }} · {{ $batch->quantity_available }}</span>
                <x-inventory.expiration-badge :date="$batch->expiration_date" />
            </a>
        @endforeach
    </div>

    {{ $batches->links() }}
</x-layouts.app>
