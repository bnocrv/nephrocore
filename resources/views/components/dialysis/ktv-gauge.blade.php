@props(['value' => null, 'target' => 1.2])
@php($percent = $value ? min(100, ((float) $value / (float) $target) * 100) : 0)
<div class="space-y-2" data-ktv-gauge data-value="{{ $value }}" data-target="{{ $target }}">
    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div>
    </div>
    <div class="flex justify-between text-xs text-slate-500"><span>Kt/V {{ $value ?? '—' }}</span><span>Meta {{ $target }}</span></div>
</div>
