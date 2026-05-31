@props(['count' => 0])

@if ($count > 0)
    <span class="absolute -right-1 -top-1 flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 text-[11px] font-bold leading-5 text-white ring-2 ring-white">
        {{ $count > 99 ? '99+' : $count }}
    </span>
@endif
