<x-layouts.app title="Exportação {{ $export->export_number }}" active="insurance-billing">
    <x-ui.card title="Arquivo de Exportação">
        <p class="text-sm text-slate-600">Checksum {{ $export->checksum }}</p>
        <p class="mt-2 text-sm text-slate-600">Status: {{ $export->status?->label() ?? $export->status }}</p>
    </x-ui.card>
</x-layouts.app>
