<x-layouts.app title="Conflitos de agenda">
    <div class="space-y-4"><h1 class="text-2xl font-bold">Conflitos abertos e histórico</h1>@foreach($conflicts as $conflict)<a href="{{ route('scheduling.conflicts.show', $conflict) }}"><x-scheduling.conflict-card :conflict="$conflict" /></a>@endforeach {{ $conflicts->links() }}</div>
</x-layouts.app>
