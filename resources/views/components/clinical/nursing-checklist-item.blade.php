@props(['item', 'run'])
<form method="POST" action="{{ route('clinical.nursing.checklists.runs.items.update', [$run, $item]) }}" class="rounded border border-slate-200 p-4">
    @csrf @method('PUT')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="max-w-2xl">
            <p class="font-semibold text-slate-950">{{ $item->templateItem?->label }}</p>
            <p class="text-sm text-slate-500">{{ $item->templateItem?->description }}</p>
            <div class="mt-2 flex flex-wrap gap-2 text-xs">
                @if($item->templateItem?->required)<x-ui.badge variant="warning">Obrigatório</x-ui.badge>@endif
                @if($item->templateItem?->blocks_completion)<x-ui.badge variant="danger">Bloqueante</x-ui.badge>@endif
                @if($item->templateItem?->generates_alert)<x-ui.badge variant="info">Gera alerta</x-ui.badge>@endif
            </div>
        </div>
        <x-clinical.nursing-checklist-status-badge :status="$item->status"/>
    </div>
    <div class="mt-4 grid gap-3 md:grid-cols-4">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="checked" value="1" @checked($item->checked)> Checado</label>
        <select name="status" class="rounded border-slate-300 text-sm">
            @foreach(\App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected($item->status === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <input name="value" value="{{ $item->value }}" placeholder="Valor/resposta" class="rounded border-slate-300 text-sm">
        <input name="notes" value="{{ $item->notes }}" placeholder="Observação" class="rounded border-slate-300 text-sm">
    </div>
    <div class="mt-3 flex justify-end"><x-ui.button size="sm" icon="check">Registrar</x-ui.button></div>
</form>
