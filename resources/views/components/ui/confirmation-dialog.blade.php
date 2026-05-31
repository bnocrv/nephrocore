@props(['id', 'title' => 'Confirmar ação', 'description' => 'Revise os dados antes de continuar.', 'confirmLabel' => 'Confirmar'])
<x-ui.modal :id="$id" :title="$title">
    <p class="text-sm leading-6 text-slate-600">{{ $description }}</p>
    <div class="mt-5 flex justify-end gap-2">{{ $slot }}<button type="submit" class="rounded bg-slate-950 px-4 py-2 text-sm font-semibold text-white">{{ $confirmLabel }}</button></div>
</x-ui.modal>
