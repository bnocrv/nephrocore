@props(['domains'])
<select name="domain_id" class="rounded-md border border-slate-200 px-3 py-2 text-sm"><option value="">Domínios</option>@foreach($domains as $domain)<option value="{{ $domain->id }}">{{ $domain->code }} · {{ $domain->name }}</option>@endforeach</select>
