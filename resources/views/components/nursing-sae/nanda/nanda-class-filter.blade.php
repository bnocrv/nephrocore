@props(['domains'])
<select name="class_id" class="rounded-md border border-slate-200 px-3 py-2 text-sm"><option value="">Classes</option>@foreach($domains as $domain)@foreach($domain->classes as $class)<option value="{{ $class->id }}">{{ $class->code }} · {{ $class->name }}</option>@endforeach @endforeach</select>
