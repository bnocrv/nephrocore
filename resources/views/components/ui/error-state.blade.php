@props(['title' => 'Não foi possível carregar os dados', 'description' => 'Tente novamente em instantes. Se o problema persistir, acione o suporte técnico.', 'icon' => 'alert-triangle'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-[var(--nc-radius-md)] border border-red-200 bg-red-50/80 px-6 py-10 text-center']) }} role="alert">
    <div class="flex size-12 items-center justify-center rounded-full bg-red-100 text-red-700"><x-ui.icon :name="$icon" size="22" /></div>
    <h3 class="mt-4 text-sm font-semibold text-red-950">{{ $title }}</h3>
    <p class="mt-1 max-w-md text-sm leading-6 text-red-700">{{ $description }}</p>
    @if(trim($slot) !== '')<div class="mt-5">{{ $slot }}</div>@endif
</div>
