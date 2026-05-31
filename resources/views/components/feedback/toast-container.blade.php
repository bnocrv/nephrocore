@php
    $toasts = collect([
        'success' => session('success') ?? session('status'),
        'error' => session('error'),
        'warning' => session('warning'),
        'info' => session('info'),
    ])->filter();
@endphp

@if ($toasts->isNotEmpty())
    <div class="fixed right-4 top-24 z-50 flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-3" data-toast-container>
        @foreach ($toasts as $type => $message)
            <x-feedback.toast :type="$type" :message="$message" />
        @endforeach
    </div>
@endif
