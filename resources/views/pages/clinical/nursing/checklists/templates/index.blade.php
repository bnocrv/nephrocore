<x-layouts.app title="Templates de Checklist" active="clinical">
    <div class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div><p class="text-xs font-semibold uppercase text-slate-500">Enfermagem</p><h1 class="text-2xl font-semibold text-slate-950">Catálogo inteligente de checklists</h1></div>
            <x-ui.button icon="plus" :href="route('clinical.nursing.checklists.templates.create')">Novo template</x-ui.button>
        </header>
        <div class="grid gap-4 md:grid-cols-3">@foreach($templates as $template)<x-ui.card><div class="flex items-start justify-between"><div><p class="text-xs font-semibold uppercase text-slate-500">{{ $template->display_type }}</p><h2 class="font-semibold">{{ $template->name }}</h2><p class="text-sm text-slate-500">{{ $template->items_count }} itens · {{ $template->display_context }}</p></div><x-ui.badge :variant="$template->active ? 'success' : 'neutral'">{{ $template->active ? 'Ativo' : 'Inativo' }}</x-ui.badge></div><p class="mt-3 text-sm text-slate-600">{{ $template->description }}</p><x-ui.button class="mt-4" size="sm" variant="secondary" :href="route('clinical.nursing.checklists.templates.show', $template)">Editar fluxo</x-ui.button></x-ui.card>@endforeach</div>
        {{ $templates->links() }}
    </div>
</x-layouts.app>
