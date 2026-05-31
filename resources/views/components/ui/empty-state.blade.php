@props(['title' => 'Nenhum registro encontrado', 'description' => 'Quando houver dados disponíveis, eles aparecerão aqui.', 'icon' => 'layers'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-[var(--nc-radius-md)] border border-dashed border-[var(--nc-border)] bg-white/70 px-6 py-10 text-center']) }}>
    <div class="flex size-12 items-center justify-center rounded-full bg-teal-50 text-teal-700">
        <x-ui.icon :name="$icon" size="22" />
    </div>
    <h3 class="mt-4 text-sm font-semibold text-slate-950">{{ $title }}</h3>
    <p class="mt-1 max-w-md text-sm leading-6 text-slate-500">{{ $description }}</p>
    @if (trim($slot) !== '')
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
