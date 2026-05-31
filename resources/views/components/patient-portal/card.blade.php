@props(['title' => null, 'subtitle' => null])
<section {{ $attributes->merge(['class' => 'rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-5 shadow-sm']) }}>
    @if($title || $subtitle)<header class="mb-4">@if($title)<h2 class="text-base font-semibold text-slate-950">{{ $title }}</h2>@endif @if($subtitle)<p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>@endif</header>@endif
    {{ $slot }}
</section>
