@props(['type'])
@php($enum = \App\Modules\Compliance\Enums\DigitalSignatureType::tryFrom((string) $type))
<x-ui.badge variant="neutral">{{ $enum?->label() ?? 'Assinatura' }}</x-ui.badge>
