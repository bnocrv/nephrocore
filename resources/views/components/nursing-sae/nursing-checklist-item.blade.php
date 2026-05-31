@props(['check'])
<div class="rounded-md bg-slate-50 px-3 py-2 text-sm"><strong>{{ $check->display_status }}</strong> · {{ $check->checked_at?->format('d/m/Y H:i') }} · {{ $check->notes }}</div>
