<x-layouts.app title="Central de Notificações" active="notifications" :breadcrumbs="[['label' => 'Notificações']]">
    <div class="space-y-6">
        <x-ui.card title="Filtros" subtitle="Refine a central por categoria, severidade, status e texto.">
            <form method="GET" class="grid gap-3 md:grid-cols-5">
                <x-ui.input name="search" label="Busca" :value="$filters['search'] ?? ''" placeholder="Título ou mensagem" />
                <x-ui.select name="category" label="Categoria">
                    <option value="">Todas</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="severity" label="Severidade">
                    <option value="">Todas</option>
                    @foreach ($severities as $severity)
                        <option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>{{ $severity->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="status" label="Status">
                    <option value="">Todas</option>
                    <option value="unread" @selected(($filters['status'] ?? '') === 'unread')>Não lidas</option>
                    <option value="read" @selected(($filters['status'] ?? '') === 'read')>Lidas</option>
                </x-ui.select>
                <div class="flex items-end gap-2">
                    <x-ui.button type="submit" icon="search">Filtrar</x-ui.button>
                    <a href="{{ route('notifications.index') }}" class="rounded-[var(--nc-radius-sm)] border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">Limpar</a>
                </div>
            </form>
        </x-ui.card>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-ui.section-header title="Mensagens" subtitle="Notificações internas reais do painel e alertas administrativos." />
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" variant="secondary" icon="check">Marcar todas como lidas</x-ui.button>
            </form>
        </div>

        <div class="space-y-3">
            @forelse ($notifications as $notification)
                <x-notifications.notification-item :notification="$notification" />
            @empty
                <x-ui.empty-state icon="bell" title="Central sem notificações" description="Alertas administrativos, segurança e comunicação interna aparecerão aqui." />
            @endforelse
        </div>

        {{ $notifications->links() }}
    </div>
</x-layouts.app>
