@props(['prescription'])
<div class="grid grid-cols-2 gap-2 text-sm md:grid-cols-4">
    <span><b>Na</b> {{ $prescription->sodium ?? '-' }}</span>
    <span><b>K</b> {{ $prescription->potassium ?? '-' }}</span>
    <span><b>Ca</b> {{ $prescription->calcium ?? '-' }}</span>
    <span><b>Bic</b> {{ $prescription->bicarbonate ?? '-' }}</span>
</div>
