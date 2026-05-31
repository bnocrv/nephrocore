<x-layouts.app title="Novo Checklist" active="clinical">
    <form method="POST" action="{{ route('clinical.nursing.checklists.templates.store') }}" class="space-y-6">@csrf
        <header><p class="text-xs font-semibold uppercase text-slate-500">Template</p><h1 class="text-2xl font-semibold">Novo checklist de enfermagem</h1></header>
        @include('pages.clinical.nursing.checklists.templates._form')
        <x-ui.button icon="save">Salvar template</x-ui.button>
    </form>
</x-layouts.app>
