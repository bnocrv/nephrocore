@props(['category'])
@php($enum = $category instanceof \App\Modules\Clinical\Enums\TimelineEventCategory ? $category : \App\Modules\Clinical\Enums\TimelineEventCategory::tryFrom((string) $category))
<span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">{{ $enum?->label() ?? 'Clínico' }}</span>
