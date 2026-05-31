@props(['indicators'])
<div class="space-y-2">@foreach($indicators as $indicator)<label class="flex gap-2 rounded-md bg-slate-50 px-3 py-2 text-sm"><input type="checkbox" name="selected_indicators[]" value="{{ $indicator->id }}" class="mt-1 rounded border-slate-300"><span><strong>{{ $indicator->display_type }}</strong><br>{{ $indicator->description }}</span></label>@endforeach</div>
