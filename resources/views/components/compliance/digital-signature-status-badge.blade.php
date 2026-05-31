@props(['status'])
@php($enum = \App\Modules\Compliance\Enums\DigitalSignatureStatus::tryFrom((string) $status))
@php($variant = match((string) $status) {'signed'=>'success','rejected','cancelled','failed'=>'danger','expired'=>'warning', default=>'info'})
<x-ui.badge :variant="$variant">{{ $enum?->label() ?? 'Indefinido' }}</x-ui.badge>
