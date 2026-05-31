@props(['name', 'checked' => false, 'disabled' => false])

<label class="inline-flex cursor-pointer items-center">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked($checked) @disabled($disabled) class="peer sr-only">
    <span class="relative h-6 w-11 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-teal-600 peer-checked:after:translate-x-5 peer-disabled:opacity-60"></span>
</label>
