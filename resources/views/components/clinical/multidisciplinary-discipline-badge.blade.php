@props(['discipline'])
@php($enum = \App\Modules\Clinical\Enums\MultidisciplinaryDiscipline::tryFrom((string) $discipline))
<x-ui.badge variant="info" dot>{{ $enum?->label() ?? 'Outra especialidade' }}</x-ui.badge>
