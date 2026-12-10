<div
    x-show="currentIndex === {{ $index }}"
    class="min-w-0 bg-white p-4 sm:p-8 rounded-2xl shadow-card border border-slate-200/80"
>
    <div class="flex items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-100">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 bg-primary-50 text-primary-700 font-bold text-xs rounded-lg border border-primary-100">
                Soal #{{ $index + 1 }}
            </span>
            <span class="text-xs font-semibold text-slate-500">({{ $q->points }} Poin)</span>
        </div>
        <div class="flex items-center gap-2">
            <span x-show="isFlagged({{ $q->id }})" x-cloak class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-semibold">
                <i data-lucide="flag" class="w-3 h-3"></i> Ditandai
            </span>
            <span class="text-xs text-slate-400 font-medium">
                {{ $q->type === 'multiple_choice' ? 'Pilihan Ganda' : 'Esai' }}
            </span>
        </div>
    </div>

    <!-- Konten Soal (Rich Text + Gambar) -->
    <x-rich-content :content="$q->question_text" class="text-sm sm:text-base font-medium text-slate-900 mb-6 select-text" />

    @if($q->type === 'multiple_choice')
    <div class="space-y-2.5">
        @foreach($q->options as $optIndex => $opt)
        <label
            class="flex items-start p-3.5 border rounded-xl cursor-pointer transition-all group"
            :class="String(answers[{{ $q->id }}] ?? '') === '{{ $opt->id }}' ? 'border-primary bg-primary-50/50 ring-1 ring-primary/20' : 'border-slate-200 hover:bg-slate-50'"
        >
            <input
                type="radio"
                name="answers[{{ $q->id }}]"
                value="{{ $opt->id }}"
                :checked="String(answers[{{ $q->id }}] ?? '') === '{{ $opt->id }}'"
                @change="setMcqAnswer({{ $q->id }}, '{{ $opt->id }}')"
                class="w-4 h-4 mt-0.5 text-primary border-slate-300 focus:ring-primary shrink-0"
            >
            <span class="w-6 font-bold text-xs text-slate-400 group-hover:text-primary ml-2.5 mt-0.5 shrink-0">{{ chr(65 + $optIndex) }}.</span>
            <x-rich-content :content="$opt->option_text" class="rich-content-inline ml-1 text-sm text-slate-800 font-medium flex-1" />
        </label>
        @endforeach
    </div>
    @else
    <div class="space-y-4 select-text" @rich-editor-change="setEssayAnswer({{ $q->id }}, $event.detail.value)">
        <x-rich-editor
            :name="'answers[' . $q->id . ']'"
            :value="$draftAnswers[$q->id] ?? ''"
            :uploadUrl="$essayUploadUrl"
            placeholder="Ketikkan jawaban uraian Anda atau tempel/unggah gambar pendukung di sini..."
        />

        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Lampirkan file dokumen tambahan (Opsional)</label>
            <input type="file" name="files[{{ $q->id }}]" class="w-full text-xs text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 transition-colors">
        </div>
    </div>
    @endif

    <!-- Tombol Navigasi Bawah Soal -->
    <div class="mt-8 pt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:flex-wrap sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="prevQuestion()"
                :disabled="forwardOnly || currentIndex === 0"
                class="eduva-btn-secondary text-xs py-2 px-3.5 disabled:opacity-40 disabled:cursor-not-allowed"
            >
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                <span>Sebelumnya</span>
            </button>

            <button
                type="button"
                @click="toggleFlag({{ $q->id }})"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border text-xs font-semibold transition-colors"
                :class="isFlagged({{ $q->id }}) ? 'bg-amber-100 border-amber-300 text-amber-900' : 'bg-white border-slate-200 text-slate-700 hover:bg-amber-50'"
            >
                <i data-lucide="flag" class="w-3.5 h-3.5"></i>
                <span x-text="isFlagged({{ $q->id }}) ? 'Hapus Tanda' : 'Tandai untuk Ditinjau'"></span>
            </button>
        </div>

        <div class="flex items-center gap-2">
            @if($index < $total - 1)
            <button
                type="button"
                @click="nextQuestion()"
                class="eduva-btn-primary text-xs py-2 px-4"
            >
                <span>Selanjutnya</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </button>
            @else
            <button
                type="button"
                @click="submitConfirmModal = true"
                class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer"
            >
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                <span>Kumpulkan Ujian</span>
            </button>
            @endif
        </div>
    </div>
</div>
