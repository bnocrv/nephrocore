@csrf
@php($currentRecall = $recall ?? null)
<div class="grid gap-3 md:grid-cols-2">
    <label class="block text-sm">Número<input class="mt-1 w-full rounded border-slate-300" name="recall_number" value="{{ old('recall_number', $currentRecall?->recall_number ?? '') }}" required></label>
    <label class="block text-sm">Título<input class="mt-1 w-full rounded border-slate-300" name="title" value="{{ old('title', $currentRecall?->title ?? '') }}" required></label>
    <label class="block text-sm">Tipo<select class="mt-1 w-full rounded border-slate-300" name="recall_type">@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('recall_type', $currentRecall?->recall_type?->value ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select></label>
    <label class="block text-sm">Severidade<select class="mt-1 w-full rounded border-slate-300" name="severity">@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(old('severity', $currentRecall?->severity?->value ?? '') === $severity->value)>{{ $severity->label() }}</option>@endforeach</select></label>
    <label class="block text-sm">Fornecedor<select class="mt-1 w-full rounded border-slate-300" name="supplier_id"><option value="">Sem fornecedor</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id', $currentRecall?->supplier_id ?? '') == $supplier->id)>{{ $supplier->legal_name }}</option>@endforeach</select></label>
    <label class="block text-sm">Prazo<input class="mt-1 w-full rounded border-slate-300" type="date" name="due_at" value="{{ old('due_at', $currentRecall?->due_at ? $currentRecall->due_at->format('Y-m-d') : '') }}"></label>
    <label class="block text-sm md:col-span-2">Descrição<textarea class="mt-1 w-full rounded border-slate-300" name="description" rows="4">{{ old('description', $currentRecall?->description ?? '') }}</textarea></label>
</div>
<button class="mt-4 rounded bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Salvar</button>
