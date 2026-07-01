<x-layouts.app title="Dashboard Sala HD" active="dialysis" :breadcrumbs="[['label' => 'Hemodiálise'], ['label' => 'Dashboard Sala HD']]">
    <div
        class="space-y-6"
        data-room-dashboard
        data-data-url="{{ route('dialysis.room-dashboard.data') }}"
        data-quick-base="{{ url('/dialysis/room-dashboard/sessions') }}"
        data-refresh-seconds="{{ $dashboard['refresh_seconds'] }}"
    >
        <section class="nc-card p-5">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Centro visual de controle</p>
                    <h2 class="mt-1 text-2xl font-bold text-slate-950">Sala de hemodiálise em operação</h2>
                    <p class="mt-2 text-sm text-slate-500">Mapa operacional com polling seguro, status composto e leitura clínica conforme RBAC.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="rounded-md bg-slate-100 px-3 py-2 font-semibold text-slate-700">Turno: <span data-current-shift>{{ $dashboard['current_shift'] }}</span></span>
                    <span class="rounded-md bg-slate-100 px-3 py-2 font-semibold text-slate-700">Atualizado: <span data-last-updated>{{ now()->format('H:i:s') }}</span></span>
                    <button type="button" class="inline-flex h-10 items-center gap-2 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white px-3 text-sm font-bold text-slate-700 shadow-[var(--nc-shadow-xs)] hover:bg-slate-50" data-refresh-button>
                        <x-ui.icon name="activity" size="16" /> Atualizar
                    </button>
                    <label class="inline-flex h-10 items-center gap-2 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white px-3 text-sm font-bold text-slate-700 shadow-[var(--nc-shadow-xs)]">
                        <input type="checkbox" class="rounded border-slate-300" data-auto-refresh-toggle checked>
                        Auto-refresh
                    </label>
                </div>
            </div>

            <form class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-6" data-dashboard-filters>
                <select name="room_id" class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Todas as salas</option>
                    @foreach($dashboard['rooms'] as $room)
                        <option value="{{ $room['id'] }}" @selected(($dashboard['filters']['room_id'] ?? null) === $room['id'])>{{ $room['name'] }}</option>
                    @endforeach
                </select>
                <select name="shift" class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm">
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->value }}" @selected(($dashboard['filters']['shift'] ?? null) === $shift->value)>{{ $shift->label() }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ $dashboard['filters']['date'] }}" class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm">
                <select name="status" class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Todos os status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($dashboard['filters']['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <label class="inline-flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="critical_only" value="1"> Só críticos</label>
                <label class="inline-flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="attention_only" value="1"> Só atenção</label>
                <label class="inline-flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="isolation_only" value="1"> Isolamento</label>
                <label class="inline-flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="in_session_only" value="1"> Em sessão</label>
                <label class="inline-flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="free_only" value="1"> Livres</label>
            </form>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-kpi-grid>
            @foreach($dashboard['kpis'] as $key => $kpi)
                <x-dialysis.room-dashboard-kpi :key-name="$key" :kpi="$kpi" />
            @endforeach
        </section>

        <section class="grid gap-6 xl:grid-cols-[1fr_340px]">
            <div class="space-y-4">
                <x-dialysis.room-dashboard-legend :statuses="$statuses" />
                <x-dialysis.room-dashboard-map :stations="$dashboard['stations']" />
            </div>
            <div class="space-y-4">
                <x-dialysis.room-dashboard-alert-panel :alerts="$dashboard['alerts']" />
                <x-dialysis.room-dashboard-critical-panel :events="$dashboard['critical_events']" />
            </div>
        </section>

        <div class="hidden rounded-md border border-red-200 bg-red-50 p-3 text-sm font-semibold text-red-700" data-dashboard-error></div>
        <x-dialysis.room-dashboard-quick-view />
    </div>
</x-layouts.app>
