@props(['columns' => []])

<section {{ $attributes->merge(['class' => 'nc-card overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            @if ($columns)
                <thead class="bg-slate-50/90 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        @foreach ($columns as $column)
                            <th class="px-5 py-3.5">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-slate-100 bg-white">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</section>
