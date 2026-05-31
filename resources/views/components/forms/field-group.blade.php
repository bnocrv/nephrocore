@props(['title' => null, 'description' => null])

<fieldset {{ $attributes->merge(['class' => 'rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white p-5']) }}>
    @if ($title || $description)
        <legend class="px-1">
            @if ($title)<span class="text-sm font-bold text-slate-950">{{ $title }}</span>@endif
            @if ($description)<span class="mt-1 block text-sm text-slate-500">{{ $description }}</span>@endif
        </legend>
    @endif
    <div class="mt-4 grid gap-4 md:grid-cols-2">{{ $slot }}</div>
</fieldset>
