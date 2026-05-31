<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <x-ui.card title="Evento clínico" subtitle="Registre observações e ocorrências sem implementar prontuário completo.">
        <div class="grid gap-4 md:grid-cols-2">
            <label class="space-y-2 text-sm font-semibold text-slate-700 md:col-span-2">Título
                <input name="title" value="{{ old('title', $event->title) }}" required class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
            </label>
            <label class="space-y-2 text-sm font-semibold text-slate-700">Tipo
                <select name="event_type" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('event_type', $event->event_type ?: 'observation') === $type->value)>{{ $type->label() }}</option>@endforeach</select>
            </label>
            <label class="space-y-2 text-sm font-semibold text-slate-700">Categoria
                <select name="category" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">@foreach($categories as $category)<option value="{{ $category->value }}" @selected(old('category', $event->category ?: 'clinical') === $category->value)>{{ $category->label() }}</option>@endforeach</select>
            </label>
            <label class="space-y-2 text-sm font-semibold text-slate-700">Severidade
                <select name="severity" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(old('severity', $event->severity ?: 'info') === $severity->value)>{{ $severity->label() }}</option>@endforeach</select>
            </label>
            <label class="space-y-2 text-sm font-semibold text-slate-700">Visibilidade
                <select name="visibility" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">@foreach($visibilities as $visibility)<option value="{{ $visibility->value }}" @selected(old('visibility', $event->visibility ?: 'normal') === $visibility->value)>{{ $visibility->label() }}</option>@endforeach</select>
            </label>
            <label class="space-y-2 text-sm font-semibold text-slate-700 md:col-span-2">Data do evento
                <input type="datetime-local" name="event_occurred_at" value="{{ old('event_occurred_at', $event->event_occurred_at?->format('Y-m-d\\TH:i')) }}" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
            </label>
            <label class="space-y-2 text-sm font-semibold text-slate-700 md:col-span-2">Resumo
                <textarea name="summary" rows="3" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">{{ old('summary', $event->summary) }}</textarea>
            </label>
            <label class="space-y-2 text-sm font-semibold text-slate-700 md:col-span-2">Descrição
                <textarea name="description" rows="6" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">{{ old('description', $event->description) }}</textarea>
            </label>
            <label class="text-sm font-semibold text-slate-700"><input type="checkbox" name="is_important" value="1" @checked(old('is_important', $event->is_important))> Importante</label>
            <label class="text-sm font-semibold text-slate-700"><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $event->is_pinned))> Fixar</label>
        </div>
    </x-ui.card>
    <aside><x-ui.card title="Paciente" subtitle="{{ $patient->registration_number }}"><p class="text-sm font-semibold text-slate-950">{{ $patient->display_name }}</p><p class="mt-1 text-xs text-slate-500">{{ $patient->unit?->name }}</p></x-ui.card></aside>
</div>
