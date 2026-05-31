@props(['data' => []])

<pre {{ $attributes->merge(['class' => 'max-h-96 overflow-auto rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-950 p-4 text-xs leading-6 text-slate-100']) }}>{{ json_encode($data ?: new stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
