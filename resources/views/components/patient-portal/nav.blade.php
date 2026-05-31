@php($items = [
    ['label' => 'Início', 'href' => route('patient-portal.dashboard')],
    ['label' => 'Meu Perfil', 'href' => route('patient-portal.profile')],
    ['label' => 'Documentos', 'href' => route('patient-portal.documents.index')],
    ['label' => 'Convênio', 'href' => route('patient-portal.insurance.index')],
    ['label' => 'Histórico', 'href' => route('patient-portal.timeline.index')],
    ['label' => 'Contatos', 'href' => route('patient-portal.contacts.index')],
    ['label' => 'Notificações', 'href' => route('patient-portal.notifications.index')],
])
<nav class="flex max-w-full gap-1 overflow-x-auto text-sm">
    @foreach($items as $item)
        <a href="{{ $item['href'] }}" class="whitespace-nowrap rounded-[var(--nc-radius-sm)] px-3 py-2 font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-950">{{ $item['label'] }}</a>
    @endforeach
</nav>
