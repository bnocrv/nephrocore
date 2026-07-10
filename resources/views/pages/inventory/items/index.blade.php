<x-layouts.app title="Itens de estoque" active="inventory">
    <x-slot:actions>
        <x-ui.button :href="route('inventory.items.create')" icon="plus">Novo item</x-ui.button>
    </x-slot:actions>

    <div class="space-y-2">
        @foreach ($items as $item)
            <a href="{{ route('inventory.items.show', $item) }}" class="block rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
                <strong>{{ $item->name }}</strong>
                <span class="text-slate-500">· {{ $item->code }}</span>
                <x-inventory.item-type-badge :type="$item->item_type" />
            </a>
        @endforeach
    </div>

    {{ $items->links() }}
</x-layouts.app>
