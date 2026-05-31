<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Timeline clínica - {{ $patient->display_name }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 28px; }
        h1 { font-size: 22px; margin: 0; }
        h2 { border-bottom: 1px solid #cbd5e1; font-size: 14px; margin-top: 28px; padding-bottom: 6px; text-transform: uppercase; color: #475569; }
        article { border: 1px solid #cbd5e1; border-radius: 6px; margin: 12px 0; padding: 12px; page-break-inside: avoid; }
        .meta { color: #64748b; font-size: 12px; margin-top: 4px; }
        .badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .badge { border: 1px solid #cbd5e1; border-radius: 4px; padding: 3px 6px; font-size: 11px; }
        p { font-size: 13px; line-height: 1.5; }
        @media print { .no-print { display: none; } body { margin: 18mm; } }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()">Imprimir</button>
    <header>
        <h1>Timeline clínica</h1>
        <p class="meta">{{ $patient->display_name }} · {{ $patient->registration_number }} · Gerado em {{ $generatedAt->format('d/m/Y H:i') }}</p>
    </header>

    @foreach($groupedEvents as $group => $items)
        <h2>{{ $group }}</h2>
        @foreach($items as $event)
            <article>
                <strong>{{ $event->title }}</strong>
                <div class="meta">{{ $event->formatted_occurred_at }} · {{ $event->typeLabel() }} · {{ $event->display_source }}</div>
                <div class="badges">
                    <span class="badge">{{ $event->human_category }}</span>
                    <span class="badge">{{ $event->human_severity }}</span>
                    <span class="badge">{{ $event->review_status }}</span>
                    @if($event->requires_attention)<span class="badge">{{ $event->attention_reason ?: 'Exige atenção' }}</span>@endif
                </div>
                @if($event->summary || $event->description)
                    <p>{{ $event->summary ?: $event->description }}</p>
                @endif
            </article>
        @endforeach
    @endforeach
</body>
</html>
