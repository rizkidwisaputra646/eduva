@php
    $initialDuration = (int) ($duration ?? 0);
    $initialHours = intdiv($initialDuration, 60);
    $initialMinutes = $initialDuration % 60;
@endphp
<div x-data="{ hours: {{ $initialHours }}, minutes: {{ $initialMinutes }}, setPreset(h, m) { this.hours = h; this.minutes = m; } }" class="space-y-2">
    <div class="grid grid-cols-2 gap-2">
        <label class="block text-[11px] font-medium text-slate-600">
            Jam
            <div class="relative mt-1">
                <input type="number" name="duration_hours" min="0" max="24" x-model.number="hours" class="eduva-input min-h-10 py-2 pr-12 text-xs font-semibold" placeholder="0">
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] text-slate-500">Jam</span>
            </div>
        </label>
        <label class="block text-[11px] font-medium text-slate-600">
            Menit
            <div class="relative mt-1">
                <input type="number" name="duration_minutes" min="0" max="59" step="5" x-model.number="minutes" class="eduva-input min-h-10 py-2 pr-14 text-xs font-semibold" placeholder="0">
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] text-slate-500">Menit</span>
            </div>
        </label>
    </div>
    <div class="flex flex-wrap items-center gap-1.5">
        <span class="mr-1 text-[10px] text-slate-500">Preset:</span>
        <button type="button" @click="setPreset(0, 30)" class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[10px] font-medium text-slate-700 hover:border-primary hover:text-primary">30 menit</button>
        <button type="button" @click="setPreset(0, 45)" class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[10px] font-medium text-slate-700 hover:border-primary hover:text-primary">45 menit</button>
        <button type="button" @click="setPreset(1, 0)" class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[10px] font-medium text-slate-700 hover:border-primary hover:text-primary">1 jam</button>
        <button type="button" @click="setPreset(1, 30)" class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[10px] font-medium text-slate-700 hover:border-primary hover:text-primary">1,5 jam</button>
        <button type="button" @click="setPreset(2, 0)" class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[10px] font-medium text-slate-700 hover:border-primary hover:text-primary">2 jam</button>
        <button type="button" @click="setPreset(0, 0)" class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[10px] font-medium text-slate-700 hover:border-primary hover:text-primary">Tanpa batas</button>
    </div>
</div>
