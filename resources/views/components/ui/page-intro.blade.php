@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'icon' => 'activity',
])

<section {{ $attributes->merge(['class' => 'nc-card overflow-hidden p-0']) }}>
    @if ($eyebrow)
        <div class="border-b border-slate-100 bg-slate-50/70 px-4 py-3 sm:px-5">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $eyebrow }}</p>
        </div>
    @endif

    <div class="flex flex-col gap-4 px-4 py-4 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex min-w-0 gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-[var(--nc-radius-md)] bg-blue-50 text-blue-700 ring-1 ring-blue-100">
                <x-ui.icon :name="$icon" size="21" />
            </span>
            <div class="min-w-0">
                <h2 class="text-xl font-bold tracking-normal text-slate-950">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-1 max-w-3xl text-sm leading-6 text-slate-500">{{ $description }}</p>
                @endif
            </div>
        </div>

        @if (trim($slot) !== '')
            <div class="nc-action-row sm:justify-end">
                {{ $slot }}
            </div>
        @endif
    </div>
</section>
