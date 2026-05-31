@props(['item'])
@if($item->is_critical)
    <x-ui.badge variant="danger" dot>Crítico</x-ui.badge>
@elseif($item->is_abnormal)
    <x-ui.badge variant="warning" dot>Alterado</x-ui.badge>
@else
    <x-ui.badge variant="success">Sem alerta</x-ui.badge>
@endif
