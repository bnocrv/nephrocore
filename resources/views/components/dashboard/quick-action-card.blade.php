@props(['action'])

@if ($action['available'])
    <a href="{{ $action['href'] }}" {{ $attributes->merge(['class' => 'nc-card nc-transition flex items-start gap-3 p-4 hover:-translate-y-0.5 hover:shadow-[var(--nc-shadow-sm)]']) }}>
@else
    <div {{ $attributes->merge(['class' => 'nc-card flex items-start gap-3 p-4 opacity-85']) }}>
@endif
        <span class="flex size-10 items-center justify-center rounded-[var(--nc-radius-sm)] bg-slate-50 text-slate-700 ring-1 ring-slate-100">
            <x-ui.icon :name="$action['icon']" size="18" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="flex flex-wrap items-center gap-2">
                <span class="font-bold text-slate-950">{{ $action['label'] }}</span>
                @unless ($action['available'])
                    <x-ui.badge variant="neutral">Em breve</x-ui.badge>
                @endunless
            </span>
            <span class="mt-1 block text-sm leading-6 text-slate-500">{{ $action['description'] }}</span>
        </span>
@if ($action['available'])
    </a>
@else
    </div>
@endif
