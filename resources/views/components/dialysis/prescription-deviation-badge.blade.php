@props(['deviation' => false])
<x-ui.badge :variant="$deviation ? 'warning' : 'success'">{{ $deviation ? 'Desvio' : 'Dentro da prescrição' }}</x-ui.badge>
