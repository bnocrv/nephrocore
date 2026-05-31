<x-layouts.app title="Categorias Documentais" active="clinical" :breadcrumbs="[['label' => 'Clinical', 'href' => route('clinical.patients.index')], ['label' => 'Categorias documentais']]">
    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-4">
            @foreach($categories as $category)
                <x-ui.card>
                    <form method="POST" action="{{ route('clinical.document-categories.update', $category) }}" class="grid gap-3 lg:grid-cols-[1fr_1fr_auto]">
                        @csrf @method('PUT')
                        <input name="name" value="{{ $category->name }}" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                        <input name="description" value="{{ $category->description }}" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                        <x-ui.button size="sm" icon="save">Salvar</x-ui.button>
                        <div class="flex flex-wrap gap-4 text-xs font-semibold text-slate-600 lg:col-span-3">
                            <label><input type="checkbox" name="is_required" value="1" @checked($category->is_required)> Obrigatório</label>
                            <label><input type="checkbox" name="requires_expiration_date" value="1" @checked($category->requires_expiration_date)> Exige validade</label>
                            <label><input type="checkbox" name="requires_approval" value="1" @checked($category->requires_approval)> Exige aprovação</label>
                            <label><input type="checkbox" name="active" value="1" @checked($category->active)> Ativa</label>
                        </div>
                    </form>
                </x-ui.card>
            @endforeach
            {{ $categories->links() }}
        </div>
        <x-ui.card title="Nova categoria" subtitle="Categorias controlam obrigatoriedade, validade e aprovação.">
            <form method="POST" action="{{ route('clinical.document-categories.store') }}" class="space-y-3">
                @csrf
                <input name="name" required placeholder="Nome" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <textarea name="description" rows="3" placeholder="Descrição" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"></textarea>
                <input name="sort_order" type="number" value="0" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <div class="space-y-2 text-sm text-slate-700">
                    <label class="block"><input type="checkbox" name="is_required" value="1"> Obrigatório</label>
                    <label class="block"><input type="checkbox" name="requires_expiration_date" value="1"> Exige validade</label>
                    <label class="block"><input type="checkbox" name="requires_approval" value="1"> Exige aprovação</label>
                    <label class="block"><input type="checkbox" name="active" value="1" checked> Ativa</label>
                </div>
                <x-ui.button class="w-full" icon="plus">Criar categoria</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
