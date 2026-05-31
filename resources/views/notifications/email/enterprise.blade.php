<x-mail::message>
# {{ $payload['title'] }}

{{ $payload['message'] }}

@isset($payload['metadata']['summary'])
{{ $payload['metadata']['summary'] }}
@endisset

@if (! empty($payload['action_url']))
<x-mail::button :url="$payload['action_url']">
{{ $payload['action_label'] ?: 'Abrir no NephroCore' }}
</x-mail::button>
@endif

Categoria: {{ $payload['category'] }}  
Severidade: {{ $payload['severity'] }}

Esta mensagem foi gerada pelo NephroCore. Dados sensíveis foram omitidos por segurança.
</x-mail::message>
