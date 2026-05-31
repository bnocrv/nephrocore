<x-layouts.app title="Regra">
    <section class="rounded-2xl border bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">{{ $rule->name }}</h1><x-scheduling.rule-status-badge :active="$rule->active" /></div>
        <p class="mt-3 text-slate-600">{{ $rule->description }}</p>
        <dl class="mt-6 grid gap-3 md:grid-cols-4"><div><dt>Código</dt><dd class="font-semibold">{{ $rule->code }}</dd></div><div><dt>Contexto</dt><dd>{{ $rule->context_type?->label() }}</dd></div><div><dt>Tipo</dt><dd>{{ $rule->rule_type?->label() }}</dd></div><div><dt>Bloqueia</dt><dd>{{ $rule->blocks_scheduling ? 'Sim' : 'Não' }}</dd></div></dl>
    </section>
</x-layouts.app>
