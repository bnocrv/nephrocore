@props(['title', 'icon' => 'activity'])

<section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-slate-50 p-4">
    <div class="mb-3 flex items-center gap-2">
        <x-ui.icon :name="$icon" size="18" class="text-slate-600" />
        <h2 class="text-sm font-bold text-slate-950">{{ $title }}</h2>
    </div>
    {{ $slot }}
</section>
