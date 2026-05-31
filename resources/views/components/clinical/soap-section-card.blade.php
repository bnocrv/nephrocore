@props(['title', 'content' => null, 'icon' => 'file-text'])
<section class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
    <div class="flex items-center gap-2">
        <x-ui.icon :name="$icon" size="16" class="text-slate-500" />
        <h3 class="text-sm font-semibold text-slate-950">{{ $title }}</h3>
    </div>
    <div class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">
        {{ filled($content) ? $content : 'Não registrado.' }}
    </div>
</section>
