@props(['item'])
<tr class="border-t border-slate-100 text-sm">
    <td class="py-2">{{ $item->item?->name }}</td>
    <td class="py-2 text-right">{{ number_format((float) $item->requested_quantity, 3, ',', '.') }}</td>
    <td class="py-2 text-right">{{ number_format((float) ($item->approved_quantity ?? 0), 3, ',', '.') }}</td>
    <td class="py-2 text-right">{{ number_format((float) $item->received_quantity, 3, ',', '.') }}</td>
    <td class="py-2 text-right">R$ {{ number_format((float) $item->total_price, 2, ',', '.') }}</td>
</tr>
