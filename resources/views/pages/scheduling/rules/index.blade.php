<x-layouts.app title="Regras do motor">
    <div class="space-y-4">
        <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Motor inteligente de agendamentos</h1><a href="{{ route('scheduling.rules.create') }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Nova regra</a></div>
        <div class="grid gap-3">
            @foreach($rules as $rule)
                <a href="{{ route('scheduling.rules.show', $rule) }}" class="rounded-2xl border bg-white p-4 shadow-sm">
                    <div class="flex justify-between"><strong>{{ $rule->name }}</strong><x-scheduling.rule-status-badge :active="$rule->active" /></div>
                    <p class="mt-1 text-sm text-slate-600">{{ $rule->context_type?->label() }} · {{ $rule->severity?->label() }} · {{ $rule->code }}</p>
                </a>
            @endforeach
        </div>
        {{ $rules->links() }}
    </div>
</x-layouts.app>
