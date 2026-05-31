<form method="POST" action="{{ $action }}" class="space-y-4 rounded-2xl border bg-white p-6 shadow-sm">
    @csrf
    @if($method !== 'POST') @method($method) @endif
    <h1 class="text-2xl font-bold">{{ $rule->exists ? 'Editar regra' : 'Nova regra' }}</h1>
    <input name="name" value="{{ old('name', $rule->name) }}" class="w-full rounded-xl border p-3" placeholder="Nome">
    <input name="code" value="{{ old('code', $rule->code) }}" class="w-full rounded-xl border p-3" placeholder="Código da classe da regra">
    <textarea name="description" class="w-full rounded-xl border p-3" placeholder="Descrição">{{ old('description', $rule->description) }}</textarea>
    <div class="grid gap-3 md:grid-cols-3">
        <select name="rule_type" class="rounded-xl border p-3">@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('rule_type', $rule->rule_type?->value) === $type->value)>{{ $type->label() }}</option>@endforeach</select>
        <select name="context_type" class="rounded-xl border p-3">@foreach($contexts as $context)<option value="{{ $context->value }}" @selected(old('context_type', $rule->context_type?->value) === $context->value)>{{ $context->label() }}</option>@endforeach</select>
        <select name="severity" class="rounded-xl border p-3">@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(old('severity', $rule->severity?->value) === $severity->value)>{{ $severity->label() }}</option>@endforeach</select>
    </div>
    <label class="flex gap-2"><input type="checkbox" name="active" value="1" @checked(old('active', $rule->active ?? true))> Ativa</label>
    <label class="flex gap-2"><input type="checkbox" name="blocks_scheduling" value="1" @checked(old('blocks_scheduling', $rule->blocks_scheduling))> Bloqueia agendamento</label>
    <button class="rounded-xl bg-slate-900 px-4 py-2 font-semibold text-white">Salvar</button>
</form>
