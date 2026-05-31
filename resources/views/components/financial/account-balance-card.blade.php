@props(['account'])
<div {{ $attributes->class('rounded border border-slate-200 bg-white p-4') }}><div class="text-sm text-slate-600">{{ $account->account_type?->label() }}</div><div class="font-semibold">{{ $account->account_name }}</div><div class="mt-2 text-2xl font-semibold">R$ {{ number_format((float)$account->balance,2,',','.') }}</div></div>
