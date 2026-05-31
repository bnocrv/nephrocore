@props(['label', 'value' => null, 'meta' => null, 'status' => null, 'detail' => null])
<x-ui.card>
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-950">{{ $value ?? '—' }}</p>
            @if($meta)<p class="mt-1 text-xs text-slate-500">Meta {{ $meta }}</p>@endif
        </div>
        @if($status)<x-dialysis.adequacy-status-badge :status="$status"/>@endif
    </div>
    @if($detail)<p class="mt-3 text-sm text-slate-600">{{ $detail }}</p>@endif
</x-ui.card>
