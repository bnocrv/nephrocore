@props(['lines' => 3])

<div {{ $attributes->merge(['class' => 'nc-card space-y-3 p-5']) }} aria-hidden="true">
    @for ($i = 0; $i < $lines; $i++)
        <div class="h-3 animate-pulse rounded-full bg-slate-200" style="width: {{ 90 - ($i * 14) }}%"></div>
    @endfor
</div>
