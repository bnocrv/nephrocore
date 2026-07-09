@props(['columns' => []])

<section {{ $attributes->merge(['class' => 'nc-card overflow-hidden']) }}>
    <div class="nc-scrollbar overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            @if ($columns)
                <thead class="bg-[var(--nc-surface-muted)] text-left text-[11px] font-bold uppercase text-slate-500">
                    <tr>
                        @foreach ($columns as $column)
                            <th class="whitespace-nowrap px-4 py-3">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-slate-100 bg-white [&_td]:px-4 [&_td]:py-3 [&_tr:hover]:bg-teal-50/40">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</section>
