<x-layouts.app title="Editar Checklist" active="clinical">
    <form method="POST" action="{{ route('clinical.nursing.checklists.templates.update', $template) }}" class="space-y-6">@csrf @method('PUT')
        <header><p class="text-xs font-semibold uppercase text-slate-500">Template</p><h1 class="text-2xl font-semibold">{{ $template->name }}</h1></header>
        @include('pages.clinical.nursing.checklists.templates._form')
        <x-ui.button icon="save">Atualizar template</x-ui.button>
    </form>
</x-layouts.app>
