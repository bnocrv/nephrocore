@props(['status'])
@php($enum = \App\Modules\Clinical\Enums\ExamRequestStatus::tryFrom((string) $status) ?? \App\Modules\Clinical\Enums\ExamItemStatus::tryFrom((string) $status))
@php($variant = match((string) $status) {'cancelled'=>'danger','reviewed','resulted'=>'success','partially_resulted','collected'=>'warning','requested'=>'info', default=>'neutral'})
<x-ui.badge :variant="$variant">{{ $enum?->label() ?? 'Indefinido' }}</x-ui.badge>
