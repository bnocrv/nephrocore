<x-layouts.app title="Agendas Profissionais" active="clinical">
    <div class="space-y-6">
        <x-ui.card>
            <form method="POST" action="{{ route('clinical.appointment-schedules.store') }}" class="grid gap-3 md:grid-cols-6">
                @csrf

                <select name="professional_user_id" class="md:col-span-2">
                    @foreach ($professionals as $professional)
                        <option value="{{ $professional->id }}">{{ $professional->full_name }}</option>
                    @endforeach
                </select>

                <input name="name" placeholder="Nome">
                <input name="start_time" value="08:00">
                <input name="end_time" value="12:00">
                <input name="appointment_duration_minutes" value="30">

                @foreach ([1, 2, 3, 4, 5] as $weekday)
                    <input type="hidden" name="weekdays[]" value="{{ $weekday }}">
                @endforeach

                <x-ui.button size="sm" icon="plus">Criar</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($schedules as $schedule)
                <x-ui.card>
                    <h2 class="font-semibold">{{ $schedule->name }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $schedule->professional?->full_name }} · {{ $schedule->start_time }}-{{ $schedule->end_time }}
                    </p>
                </x-ui.card>
            @endforeach
        </div>

        {{ $schedules->links() }}
    </div>
</x-layouts.app>
