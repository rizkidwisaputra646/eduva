@php
    $value = $value ?? '';
    $initialDate = $value ? substr($value, 0, 10) : '';
    $initialTime = $value ? substr($value, 11, 5) : '';
@endphp
<div x-data="{ date: @js($initialDate), time: @js($initialTime) }" class="min-w-0">
    <input type="hidden" name="{{ $name }}" :value="date && time ? `${date}T${time}` : ''">
    <label class="mb-1 block text-[11px] font-semibold text-slate-700">
        {{ $label }} <span class="font-normal text-slate-500">(WIB)</span>
        @if($required ?? false)<span class="text-rose-600">*</span>@endif
    </label>
    <div class="grid grid-cols-[minmax(0,1.3fr)_minmax(0,0.85fr)] gap-2">
        <input type="date" x-model="date" @if($required ?? false) required @endif class="eduva-input min-h-10 bg-slate-50 px-3 py-2 text-xs focus:bg-white">
        <input type="time" x-model="time" @if($required ?? false) required @endif class="eduva-input min-h-10 bg-slate-50 px-3 py-2 text-xs focus:bg-white">
    </div>
</div>
