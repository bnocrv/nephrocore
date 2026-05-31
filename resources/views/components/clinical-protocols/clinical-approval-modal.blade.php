@props(['execution'])
<div class="mt-4 grid gap-2 sm:grid-cols-2">
    <form method="POST" action="{{ route('clinical-protocols.executions.approve', $execution) }}" class="space-y-2">
        @csrf
        <textarea name="justification" rows="2" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Justificativa opcional"></textarea>
        <x-ui.button icon="check">Aprovar</x-ui.button>
    </form>
    <form method="POST" action="{{ route('clinical-protocols.executions.reject', $execution) }}" class="space-y-2">
        @csrf
        <textarea name="justification" rows="2" required class="w-full rounded-lg border-slate-300 text-sm" placeholder="Justificativa da rejeição"></textarea>
        <x-ui.button variant="secondary" icon="x">Rejeitar</x-ui.button>
    </form>
</div>
