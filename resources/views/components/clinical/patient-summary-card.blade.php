@props(['patient'])

<section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xl font-bold text-slate-950">{{ $patient->display_name }}</h2>
                <x-clinical.patient-status-badge :status="$patient->status" />
            </div>
            <p class="mt-1 text-sm font-semibold text-slate-500">{{ $patient->registration_number }} · {{ $patient->formatted_cpf ?: 'CPF não informado' }}</p>
            <p class="mt-3 text-sm leading-6 text-slate-600">{{ $patient->unit?->name ?? 'Sem unidade vinculada' }}</p>
        </div>
        <div class="grid grid-cols-2 gap-3 text-sm sm:text-right">
            <div>
                <p class="font-bold text-slate-950">{{ $patient->age ?? '-' }}</p>
                <p class="text-xs text-slate-500">idade</p>
            </div>
            <div>
                <p class="font-bold text-slate-950">{{ $patient->gender_label }}</p>
                <p class="text-xs text-slate-500">sexo</p>
            </div>
        </div>
    </div>
</section>
