@props(['status'])
@php($enum = \App\Modules\Dialysis\Enums\HemodialysisSessionStatus::tryFrom((string) $status))
@php($variant = match((string) $status) {'in_progress' => 'success', 'completed' => 'info', 'cancelled', 'interrupted' => 'danger', 'paused', 'waiting', 'scheduled' => 'warning', default => 'neutral'})
<x-ui.badge :variant="$variant">{{ $enum?->label() ?? 'Sessão' }}</x-ui.badge>
