<x-layouts.app title="Conflito">
    <div class="space-y-4"><x-scheduling.conflict-card :conflict="$conflict" /><x-scheduling.override-warning /><form method="POST" action="{{ route('scheduling.conflicts.resolve', $conflict) }}" class="rounded-2xl border bg-white p-4">@csrf @method('PATCH')<textarea name="resolution_notes" class="w-full rounded-xl border p-3" placeholder="Justificativa"></textarea><button class="mt-3 rounded-xl bg-emerald-700 px-4 py-2 text-white">Resolver</button></form></div>
</x-layouts.app>
