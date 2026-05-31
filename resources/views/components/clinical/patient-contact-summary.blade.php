@props(['contact'])
<div class="rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-950">{{ $contact->display_name }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $contact->relationshipLabel() }} · {{ $contact->formatted_phone ?: 'sem telefone' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-clinical.contact-type-badge :type="$contact->contact_type" />
            @if(! $contact->active)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">Inativo</span>@endif
        </div>
    </div>
    <p class="mt-3 text-xs leading-5 text-slate-500">{{ ucfirst($contact->responsibility_summary) }} · {{ ucfirst($contact->authorization_summary) }}</p>
</div>
