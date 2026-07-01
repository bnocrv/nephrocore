@props(['intervention'])

<article {{ $attributes->class('nc-card p-4') }}>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <h3 class="font-semibold text-slate-950">{{ $intervention->title }}</h3>
            <p class="mt-1 text-xs font-medium text-slate-500">{{ $intervention->code }} · {{ $intervention->domain?->name }}</p>
        </div>
    </div>

    <p class="mt-3 text-sm leading-6 text-slate-600">{{ $intervention->definition }}</p>

    <div class="mt-4">
        <x-nursing-sae.nic.nic-activity-list :activities="$intervention->activities" />
    </div>
</article>
