@props(['note'])
@if($note->requires_follow_up)
    <x-ui.badge variant="warning" dot>
        Follow-up {{ $note->follow_up_at ? $note->follow_up_at->format('d/m/Y H:i') : 'pendente' }}
    </x-ui.badge>
@endif
