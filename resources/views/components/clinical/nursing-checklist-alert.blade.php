@props(['run'])
@if($run->pending_required_count || $run->critical_failures_count)
    <div class="rounded border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
        <strong>Atenção assistencial:</strong>
        {{ $run->pending_required_count }} obrigatórios pendentes · {{ $run->critical_failures_count }} falhas críticas.
    </div>
@endif
