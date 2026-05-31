<x-layouts.app title="Avaliar agenda">
    <div class="space-y-4">
        <form method="POST" action="{{ route('scheduling.evaluate') }}" class="grid gap-3 rounded-2xl border bg-white p-6 shadow-sm md:grid-cols-2">@csrf
            <input name="context_type" class="rounded-xl border p-3" placeholder="medical_appointment">
            <input name="unit_id" class="rounded-xl border p-3" placeholder="Unidade">
            <input name="patient_id" class="rounded-xl border p-3" placeholder="Paciente">
            <input name="professional_id" class="rounded-xl border p-3" placeholder="Profissional">
            <input name="starts_at" class="rounded-xl border p-3" placeholder="2026-05-30 08:00">
            <input name="ends_at" class="rounded-xl border p-3" placeholder="2026-05-30 08:30">
            <button class="rounded-xl bg-slate-900 px-4 py-2 font-semibold text-white md:col-span-2">Executar motor</button>
        </form>
        <x-scheduling.engine-result-panel :result="$result" />
    </div>
</x-layouts.app>
