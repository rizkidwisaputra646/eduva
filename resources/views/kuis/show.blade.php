<x-app-layout>
    <a class="block p-4 text-blue-700" href="{{ url('/guru/ujian/'.$quiz->id.'/monitoring') }}">Live Monitoring Ujian</a>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <x-breadcrumb :items="['Kelas & Mata Pelajaran' => route('kelas.index'), ($quiz->course->title ?? 'Kelas') => route('kelas.show', $quiz->course_id), ('Kelola Soal ' . $quiz->title) => '']" />
                <h2 class="font-bold text-2xl text-gray-900 leading-tight flex items-center">
                    Kelola Kuis/Tugas: {{ $quiz->title }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Mata Pelajaran: {{ $quiz->course->title }}</p>
            </div>
            <a href="{{ route('kelas.show', $quiz->course_id) }}" class="text-xs font-semibold text-gray-500 hover:text-gray-700">
                &larr; Kembali ke Kelas
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if($quiz->type === 'quiz')
            <a class="eduva-btn-secondary" href="{{ route('bank.index', $quiz) }}">Bank soal dan paket ujian</a>
            <a class="eduva-btn-secondary" href="{{ route('essays.review', $quiz) }}">Tinjau kemiripan esai</a>
        @endif
        @if(session('success'))
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-200 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if(session('info'))
            <div class="bg-primary-50 text-primary-700 p-4 rounded-xl border border-primary-100 text-sm font-medium">
                {{ session('info') }}
            </div>
        @endif
        @if($errors->any())
            <div role="alert" class="bg-rose-50 text-rose-700 p-3 rounded-xl border border-rose-200 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        @php
            $mediaUploadUrl = route('quizzes.media.upload', $quiz->id);
            $examPolicy = array_replace(\App\Services\ExamMonitoringService::policy($quiz), is_array($quiz->monitoring_policy) ? $quiz->monitoring_policy : []);
            $thresholdAction = $examPolicy['threshold_action'] ?? ($examPolicy['auto_submit'] ? 'auto_submit' : 'warning');
        @endphp

        <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center flex-wrap gap-2 mb-1">
                    <h3 class="font-bold text-lg text-slate-900">Total Soal: {{ $quiz->questions->count() }}</h3>
                    @if($quiz->detect_tab_switch)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                        <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                        Deteksi Pindah Tab: Aktif (Batas {{ $examPolicy['threshold'] ?? 3 }}x)
                    </span>
                    @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-50 text-slate-500 border border-slate-200">
                        Deteksi Pindah Tab: Nonaktif
                    </span>
                    @endif

                    @if($quiz->duration)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-700 border border-primary-100">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                        Durasi: {{ $quiz->formatted_duration }}
                    </span>
                    @endif
                </div>
                <p class="text-sm text-slate-500">Total Poin Maksimal: {{ $quiz->questions->sum('points') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" x-data @click="$dispatch('open-modal', 'preview-quiz-modal')" class="eduva-btn-secondary text-xs py-2 px-3.5">
                    <i data-lucide="eye" class="w-4 h-4 text-primary"></i>
                    <span>Preview Tampilan Siswa</span>
                </button>
                <a href="{{ url('/guru/ujian/'.$quiz->id.'/monitoring') }}" class="eduva-btn-primary text-xs py-2 px-3.5">
                    <i data-lucide="activity" class="w-4 h-4"></i>
                    <span>Live Monitoring Ujian</span>
                </a>
            </div>
        </div>

        @if($quiz->description)
        <div class="bg-white rounded-xl border border-slate-200/80 p-4">
            <h3 class="text-sm font-bold text-slate-800 mb-2">Petunjuk / Deskripsi</h3>
            <x-rich-content :content="$quiz->description" class="text-sm text-slate-600" />
        </div>
        @endif

        <!-- Pengaturan Percobaan dan Ujian Ulang -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
            <form method="POST" action="{{ route('quizzes.attempt-settings', $quiz->id) }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 space-y-3">
                @csrf
                <div>
                    <h4 class="font-bold text-sm text-slate-900">Pengaturan Percobaan dan Ujian Ulang</h4>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-3 gap-y-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Maksimal Percobaan</label>
                        <input type="number" name="max_attempts" min="1" max="100" value="{{ old('max_attempts', $quiz->max_attempts) }}" class="eduva-input min-h-10 py-2 text-xs" placeholder="Kosong = tanpa batas">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Kebijakan Nilai</label>
                        <select name="grade_policy" class="eduva-input min-h-10 py-2 text-xs" required>
                            <option value="highest" @selected($quiz->grade_policy === 'highest')>Nilai tertinggi</option>
                            <option value="latest" @selected($quiz->grade_policy === 'latest')>Nilai terakhir</option>
                            <option value="all" @selected($quiz->grade_policy === 'all')>Semua percobaan disimpan</option>
                        </select>
                    </div>
                    <div>
                        @include('kuis.partials.schedule-field', [
                            'name' => 'start_time',
                            'label' => 'Waktu Mulai Akses',
                            'value' => old('start_time', $quiz->start_time?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i')),
                        ])
                    </div>
                    <div>
                        @include('kuis.partials.schedule-field', [
                            'name' => 'deadline',
                            'label' => 'Batas Waktu Akses',
                            'value' => old('deadline', $quiz->deadline?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i')),
                        ])
                    </div>
                    <div class="sm:col-span-2">
                        <span class="mb-1 block text-[11px] font-semibold text-slate-700">Durasi Ujian</span>
                        @include('kuis.partials.duration-inputs', ['duration' => $quiz->duration])
                    </div>
                    <label class="sm:col-span-2 flex items-center gap-2 text-[11px] font-semibold text-slate-700">
                        <input type="checkbox" name="allow_retake" value="1" @checked($quiz->allow_retake) class="rounded text-primary border-slate-300">
                        Izinkan siswa mengulang ujian
                    </label>
                </div>
                <button type="submit" class="eduva-btn-primary justify-center text-xs py-2 px-4">Simpan Pengaturan Percobaan</button>
            </form>

            <form method="POST" action="{{ route('quizzes.reopen', $quiz->id) }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 space-y-3">
                @csrf
                <div>
                    <h4 class="font-bold text-sm text-slate-900">Mulai Ulang Ujian</h4>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-3 gap-y-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Peserta</label>
                        <select name="participant_scope" x-data="{ scope: 'all' }" x-model="scope" class="eduva-input min-h-10 py-2 text-xs" @change="$dispatch('participant-change', scope)">
                            <option value="all">Seluruh siswa</option>
                            <option value="selected">Siswa tertentu</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Maksimal Percobaan</label>
                        <input type="number" name="attempt_limit" min="1" max="100" value="{{ $quiz->max_attempts }}" class="eduva-input min-h-10 py-2 text-xs" placeholder="Kosong = tanpa batas">
                    </div>
                    <div class="sm:col-span-2" x-data="{ scope: 'all' }" @participant-change.window="scope = $event.detail" x-show="scope === 'selected'" x-cloak>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Siswa</label>
                        <select name="student_ids[]" multiple class="eduva-input py-2 text-xs min-h-20">
                            @foreach($quiz->course->students()->orderBy('name')->get() as $student)
                                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->identity_number ?? $student->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        @include('kuis.partials.schedule-field', ['name' => 'start_time', 'label' => 'Waktu Mulai Akses', 'value' => old('start_time', ''), 'required' => true])
                    </div>
                    <div>
                        @include('kuis.partials.schedule-field', ['name' => 'deadline', 'label' => 'Batas Waktu Akses', 'value' => old('deadline', ''), 'required' => true])
                    </div>
                    <div class="sm:col-span-2">
                        <span class="mb-1 block text-[11px] font-semibold text-slate-700">Durasi Ujian</span>
                        @include('kuis.partials.duration-inputs', ['duration' => $quiz->duration])
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Kebijakan Nilai</label>
                        <select name="grade_policy" class="eduva-input min-h-10 py-2 text-xs" required>
                            <option value="highest">Nilai tertinggi</option>
                            <option value="latest">Nilai terakhir</option>
                            <option value="all">Semua percobaan disimpan</option>
                        </select>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-[11px] font-semibold text-slate-700">
                    <input type="checkbox" name="allow_retake" value="1" checked class="rounded text-primary border-slate-300">
                    Aktifkan kesempatan mengulang
                </label>
                <button type="submit" class="eduva-btn-primary justify-center text-xs py-2 px-4">Mulai Ulang Ujian</button>
            </form>
        </div>

        <!-- Pengaturan Exam Monitoring Per Ujian -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5" x-data="{
            enabled: {{ $examPolicy['enabled'] ? 'true' : 'false' }},
            threshold: {{ (int) ($examPolicy['threshold'] ?? 3) }},
            action: '{{ $thresholdAction }}',
            allowResume: {{ ($examPolicy['allow_resume_after_threshold'] ?? false) ? 'true' : 'false' }},
            saving: false,
            savedMsg: '',
            errorMsg: '',
            async savePolicy() {
                this.saving = true;
                this.savedMsg = '';
                this.errorMsg = '';
                try {
                    const token = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content') || '';
                    const res = await fetch('{{ url('/guru/ujian/'.$quiz->id.'/monitoring/settings') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            enabled: this.enabled,
                            threshold: Number(this.threshold),
                            auto_submit: this.action === 'auto_submit',
                            allow_resume_after_threshold: this.allowResume,
                            threshold_action: this.action,
                            preset: 'custom'
                        })
                    });
                    if (res.ok) {
                        this.savedMsg = 'Pengaturan monitoring tersimpan.';
                        setTimeout(() => this.savedMsg = '', 3000);
                    } else {
                        const data = await res.json();
                        this.errorMsg = data.message || 'Pengaturan tidak dapat disimpan.';
                    }
                } catch (error) {
                    this.errorMsg = error.message || 'Pengaturan tidak dapat disimpan.';
                } finally {
                    this.saving = false;
                }
            }
        }">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-slate-900">Pengaturan Exam Monitoring (Deteksi Perpindahan Tab)</h4>
                        <p class="text-xs text-slate-500">Konfigurasi pengawasan browser dan tindakan otomatis saat batas perpindahan tab tercapai.</p>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" x-model="enabled" class="w-4 h-4 rounded text-primary border-slate-300 focus:ring-primary/20">
                    <span class="text-xs font-semibold text-slate-700" x-text="enabled ? 'Deteksi Aktif' : 'Deteksi Nonaktif'"></span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end" x-show="enabled" x-cloak>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Maksimal Perpindahan Tab</label>
                    <input type="number" x-model="threshold" min="1" max="20" class="eduva-input py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tindakan Saat Batas Tercapai</label>
                    <select x-model="action" class="eduva-input py-2 text-xs">
                        <option value="warning">Peringatan — siswa tetap melanjutkan</option>
                        <option value="lock_exam">Kunci ujian — guru membuka akses</option>
                        <option value="auto_submit">Kumpulkan ujian secara otomatis</option>
                        <option value="close_exam">Tutup ujian — hentikan akses</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" x-model="allowResume" :disabled="action !== 'close_exam'" class="w-4 h-4 rounded text-primary border-slate-300">
                    Izinkan tombol Kembali ke Soal setelah ujian ditutup
                </label>
                <div class="flex items-center gap-3">
                    <button type="button" @click="savePolicy()" :disabled="saving" class="eduva-btn-primary text-xs py-2 px-4">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Pengaturan'"></span>
                    </button>
                    <span x-show="savedMsg" x-text="savedMsg" class="text-xs font-semibold text-emerald-600"></span>
                    <span x-show="errorMsg" x-text="errorMsg" class="text-xs font-semibold text-rose-600"></span>
                </div>
            </div>
            <div class="mt-2 flex items-center gap-3" x-show="!enabled">
                <button type="button" @click="savePolicy()" :disabled="saving" class="eduva-btn-secondary text-xs py-1.5 px-3">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Status Nonaktif'"></span>
                </button>
                <span x-show="savedMsg" x-text="savedMsg" class="text-xs font-semibold text-emerald-600"></span>
                <span x-show="errorMsg" x-text="errorMsg" class="text-xs font-semibold text-rose-600"></span>
            </div>
        </div>

        <!-- Dua Metode Pembuatan Soal: Manual vs AI Question Generator -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Metode 1: Buat Soal Manual -->
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-xs flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5 mb-1.5">
                        <div class="w-8 h-8 rounded-lg bg-primary-50 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </div>
                        <h4 class="font-bold text-sm text-slate-900">Buat Soal Manual &amp; Template</h4>
                    </div>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Tambahkan soal pilihan ganda atau esai satu per satu, atau impor massal menggunakan template dokumen Word (.docx).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button x-data @click="$dispatch('open-modal', 'add-mcq')" class="px-3.5 py-2 bg-primary-50 text-primary-700 rounded-lg font-semibold text-xs hover:bg-primary-100/70 transition-colors">
                        + Pilihan Ganda
                    </button>
                    <button x-data @click="$dispatch('open-modal', 'add-essay')" class="px-3.5 py-2 bg-primary text-white rounded-lg font-semibold text-xs hover:bg-primary-hover transition-colors shadow-2xs">
                        + Esai
                    </button>
                    <button x-data @click="$dispatch('open-modal', 'import-word-modal')" class="px-3.5 py-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 rounded-lg font-semibold text-xs transition-colors inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        Import Word (.docx)
                    </button>
                </div>
            </div>

            <!-- Metode 2: AI Question Generator -->
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-xs flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            </div>
                            <h4 class="font-bold text-sm text-slate-900">AI Question Generator</h4>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">Otomatis dari Dokumen</span>
                    </div>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Unggah materi PDF, Word, PowerPoint, atau TXT agar AI menyusun soal pilihan ganda atau esai siap periksa &amp; edit.
                    </p>
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <a href="{{ route('quizzes.ai-generator.show', $quiz->id) }}" class="px-4 py-2 bg-purple-700 hover:bg-[#784FA3] text-white rounded-lg font-semibold text-xs transition-colors shadow-2xs inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <span>Buat Soal dengan AI</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            @forelse($quiz->questions as $index => $question)
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex justify-between items-start mb-4 gap-4">
                    <div class="flex items-start gap-2 font-semibold text-base text-slate-900 flex-1">
                        <span class="text-slate-400 font-bold shrink-0">{{ $index + 1 }}.</span>
                        <x-rich-content :content="$question->question_text" class="flex-1" />
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-block px-2.5 py-1 bg-gray-100 text-gray-700 rounded text-xs font-semibold">
                            {{ $question->points }} Poin
                        </span>
                        <button type="button" x-data @click="$dispatch('open-modal', 'edit-question-{{ $question->id }}')" class="p-1 text-gray-400 hover:text-indigo-600 rounded hover:bg-indigo-50 transition-colors" title="Edit Soal">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </button>
                        <form method="POST" action="{{ route('questions.destroy', $question->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus soal ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1 text-gray-400 hover:text-red-600 rounded hover:bg-red-50 transition-colors" title="Hapus Soal">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
                
                @if($question->type === 'multiple_choice')
                    <div class="space-y-2 mt-4 pl-6 border-l-2 border-slate-100">
                        @foreach($question->options as $optIndex => $option)
                        <div class="flex items-start p-2.5 rounded-xl {{ $option->is_correct ? 'bg-emerald-50 border border-emerald-200' : 'bg-slate-50 border border-transparent' }}">
                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold mr-3 shrink-0 mt-0.5 {{ $option->is_correct ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-700' }}">
                                {{ chr(65 + $optIndex) }}
                            </span>
                            <x-rich-content :content="$option->option_text" class="rich-content-inline text-sm flex-1 {{ $option->is_correct ? 'text-emerald-900 font-medium' : 'text-slate-700' }}" />
                            @if($option->is_correct)
                                <i data-lucide="check" class="w-4 h-4 ml-auto text-emerald-600 shrink-0 mt-1"></i>
                            @endif
                        </div>
                        @endforeach
                    </div>
                @else
                    <div class="mt-4 pl-6 border-l-2 border-gray-100">
                        <p class="text-sm text-gray-500 italic">Tipe: Soal Esai (Penilaian manual atau bantuan AI Tutor)</p>
                    </div>
                @endif

                @if($question->explanation)
                <div class="mt-3.5 p-3 bg-slate-50 rounded-lg border border-slate-200/80 text-xs text-slate-700 flex items-start gap-2">
                    <svg class="w-4 h-4 text-indigo-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>
                        <span class="font-bold text-slate-800">{{ $question->type === 'multiple_choice' ? 'Pembahasan:' : 'Pedoman Jawaban:' }}</span>
                        <span>{{ $question->explanation }}</span>
                    </div>
                </div>
                @endif

                <!-- Modal Edit Soal -->
                <x-modal name="edit-question-{{ $question->id }}" focusable>
                    <form method="POST" action="{{ route('questions.update', $question->id) }}" class="p-6">
                        @csrf
                        @method('PUT')
                        
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                            <h2 class="text-lg font-bold text-gray-900">
                                Edit {{ $question->type === 'multiple_choice' ? 'Soal Pilihan Ganda' : 'Soal Esai' }} #{{ $index + 1 }}
                            </h2>
                            <span class="text-xs px-2.5 py-0.5 rounded-full font-bold {{ $question->type === 'multiple_choice' ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $question->type === 'multiple_choice' ? 'Pilihan Ganda' : 'Esai' }}
                            </span>
                        </div>

                        <div class="space-y-4 max-h-[70vh] overflow-y-auto pr-1">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pertanyaan / Soal</label>
                                <x-rich-editor name="question_text" :value="$question->question_text" :uploadUrl="$mediaUploadUrl" placeholder="Tulis pertanyaan atau sisipkan gambar..." />
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Bobot Poin Nilai</label>
                                <input type="number" name="points" value="{{ $question->points }}" min="1" max="100" required class="eduva-input">
                            </div>

                            @if($question->type === 'multiple_choice')
                                @php
                                    $opts = $question->options->values();
                                    $letters = ['A', 'B', 'C', 'D', 'E'];
                                    $correctIndex = 0;
                                    foreach($opts as $i => $o) {
                                        if ($o->is_correct) { $correctIndex = $i; break; }
                                    }
                                @endphp
                                <div class="pt-3 border-t border-slate-100 space-y-3">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Pilihan Jawaban &amp; Kunci Benar</label>
                                        <span class="text-[11px] text-slate-400">Setiap pilihan mendukung teks &amp; gambar</span>
                                    </div>

                                    @foreach($letters as $lIdx => $letter)
                                    @php
                                        $optText = isset($opts[$lIdx]) ? $opts[$lIdx]->option_text : '';
                                    @endphp
                                    <div class="space-y-1.5 p-3 rounded-xl bg-slate-50/70 border border-slate-200/80">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-slate-700">Pilihan {{ $letter }} {{ $lIdx >= 4 ? '(Opsional)' : '' }}</span>
                                            <label class="flex items-center text-xs font-semibold text-emerald-700 cursor-pointer">
                                                <input type="radio" name="correct_option" value="{{ $lIdx }}" {{ $correctIndex == $lIdx ? 'checked' : '' }} class="mr-1.5 text-primary focus:ring-primary">
                                                Kunci Benar
                                            </label>
                                        </div>
                                        <x-rich-editor :name="'options[' . $lIdx . ']'" :value="$optText" :uploadUrl="$mediaUploadUrl" :compact="true" :placeholder="'Isi pilihan ' . $letter . ' (teks / gambar)...'" />
                                    </div>
                                    @endforeach
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pembahasan Soal (Opsional)</label>
                                    <textarea name="explanation" rows="2" class="eduva-input text-sm" placeholder="Tuliskan pembahasan atau rumus untuk siswa...">{{ $question->explanation }}</textarea>
                                </div>
                            @else
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pedoman Jawaban / Rubrik Penilaian (Opsional)</label>
                                    <textarea name="explanation" rows="3" class="eduva-input text-sm" placeholder="Poin penting atau kriteria yang harus dijawab siswa...">{{ $question->explanation }}</textarea>
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 flex justify-end gap-3 pt-3 border-t border-gray-100">
                            <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 text-xs font-medium">Batal</button>
                            <button type="submit" class="px-5 py-2.5 bg-primary text-white rounded-lg hover:bg-primary-dark text-xs font-semibold shadow-xs">Simpan Perubahan Soal</button>
                        </div>
                    </form>
                </x-modal>
            </div>
            @empty
            <div class="bg-white p-8 text-center rounded-xl border border-gray-200 text-gray-500">
                Belum ada soal. Silakan tambahkan soal pilihan ganda atau esai.
            </div>
            @endforelse
        </div>

        <!-- Modal Pilihan Ganda -->
        <x-modal name="add-mcq" focusable>
            <form method="post" action="{{ route('questions.store', $quiz->id) }}" class="p-6">
                @csrf
                <input type="hidden" name="type" value="multiple_choice">
                
                <h2 class="text-lg font-bold text-slate-900 mb-4">Tambah Soal Pilihan Ganda</h2>

                <div class="space-y-4 max-h-[70vh] overflow-y-auto pr-1">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pertanyaan (Teks &amp; Gambar)</label>
                        <x-rich-editor name="question_text" :uploadUrl="$mediaUploadUrl" placeholder="Tulis pertanyaan atau tempel/unggah gambar..." />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Poin / Bobot Nilai</label>
                        <input type="number" name="points" value="10" min="1" required class="eduva-input">
                    </div>

                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-slate-700 uppercase tracking-wider">Pilihan Jawaban (A–E)</p>
                            <span class="text-[11px] text-slate-400">Setiap pilihan mendukung teks &amp; gambar</span>
                        </div>

                        @foreach(['A', 'B', 'C', 'D', 'E'] as $optIdx => $optLetter)
                        <div class="space-y-1.5 p-3 rounded-xl bg-slate-50/70 border border-slate-200/80">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-700">Pilihan {{ $optLetter }} {{ $optIdx === 4 ? '(Opsional)' : '' }}</span>
                                <label class="flex items-center text-xs font-semibold text-emerald-700 cursor-pointer">
                                    <input type="radio" name="correct_option" value="{{ $optIdx }}" {{ $optIdx === 0 ? 'required' : '' }} class="mr-1.5 text-primary">
                                    Kunci Benar
                                </label>
                            </div>
                            <x-rich-editor :name="'options[' . $optIdx . ']'" :uploadUrl="$mediaUploadUrl" :compact="true" :placeholder="'Isi pilihan ' . $optLetter . ' (teks / gambar)...'" />
                        </div>
                        @endforeach
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pembahasan / Penjelasan Jawaban (Opsional)</label>
                        <textarea name="explanation" rows="2" class="eduva-input text-sm" placeholder="Tuliskan pembahasan untuk membantu pemahaman siswa..."></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" x-on:click="$dispatch('close')" class="eduva-btn-secondary text-xs">Batal</button>
                    <button type="submit" class="eduva-btn-primary text-xs">Simpan Soal</button>
                </div>
            </form>
        </x-modal>

        <!-- Modal Esai -->
        <x-modal name="add-essay" focusable>
            <form method="post" action="{{ route('questions.store', $quiz->id) }}" class="p-6">
                @csrf
                <input type="hidden" name="type" value="essay">
                
                <h2 class="text-lg font-bold text-slate-900 mb-4">Tambah Soal Esai</h2>

                <div class="space-y-4 max-h-[70vh] overflow-y-auto pr-1">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pertanyaan Esai (Teks &amp; Gambar)</label>
                        <x-rich-editor name="question_text" :uploadUrl="$mediaUploadUrl" placeholder="Ketikkan instruksi atau pertanyaan esai..." />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Poin / Bobot Nilai</label>
                        <input type="number" name="points" value="20" min="1" required class="eduva-input">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pedoman Jawaban / Rubrik Penilaian (Opsional)</label>
                        <textarea name="explanation" rows="2" class="eduva-input text-sm" placeholder="Poin penting atau kriteria yang harus dijawab siswa..."></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" x-on:click="$dispatch('close')" class="eduva-btn-secondary text-xs">Batal</button>
                    <button type="submit" class="eduva-btn-primary text-xs">Simpan Soal</button>
                </div>
            </form>
        </x-modal>

        <!-- Modal Preview Tampilan Siswa -->
        <x-modal name="preview-quiz-modal" focusable>
            <div class="p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Preview Tampilan Siswa</h2>
                        <p class="text-xs text-slate-500">Format soal dan gambar yang dilihat siswa saat mengerjakan ujian.</p>
                    </div>
                    <button type="button" x-on:click="$dispatch('close')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">&times;</button>
                </div>

                <div class="space-y-5 max-h-[70vh] overflow-y-auto pr-1">
                    @forelse($quiz->questions as $pIdx => $pQ)
                    <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/40">
                        <div class="flex items-center justify-between mb-3">
                            <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-700">Soal #{{ $pIdx + 1 }} ({{ $pQ->points }} Poin)</span>
                            <span class="text-xs text-slate-400">{{ $pQ->type === 'multiple_choice' ? 'Pilihan Ganda' : 'Esai' }}</span>
                        </div>
                        <x-rich-content :content="$pQ->question_text" class="text-sm text-slate-900 mb-4" />
                        @if($pQ->type === 'multiple_choice')
                            <div class="space-y-2">
                                @foreach($pQ->options as $pOptIdx => $pOpt)
                                <div class="flex items-start gap-2.5 p-3 rounded-xl bg-white border border-slate-200">
                                    <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">{{ chr(65 + $pOptIdx) }}</span>
                                    <x-rich-content :content="$pOpt->option_text" class="rich-content-inline text-sm text-slate-800 flex-1" />
                                </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-3 rounded-xl bg-white border border-dashed border-slate-300 text-xs text-slate-400">
                                Area jawaban esai siswa (mendukung rich text dan lampiran gambar)
                            </div>
                        @endif
                    </div>
                    @empty
                    <p class="text-sm text-slate-500 text-center py-8">Belum ada soal untuk dipratinjau.</p>
                    @endforelse
                </div>

                <div class="mt-5 flex justify-end pt-3 border-t border-slate-100">
                    <button type="button" x-on:click="$dispatch('close')" class="eduva-btn-secondary text-xs">Tutup Preview</button>
                </div>
            </div>
        </x-modal>

        <!-- Modal Import Soal Word (.docx) -->
        <x-modal name="import-word-modal" focusable>
            <div x-data="{ qType: 'multiple_choice' }" class="p-6">
                <div class="flex items-center gap-3 pb-4 border-b border-gray-100 mb-5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Import Soal dari Microsoft Word</h2>
                        <p class="text-xs text-gray-500">Unggah berkas .docx yang berisi daftar soal pilihan ganda atau esai.</p>
                    </div>
                </div>

                <!-- Step 1: Download Template -->
                <div class="mb-6 p-4 bg-slate-50 rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-800 text-[11px] font-bold flex items-center justify-center">1</span>
                            Unduh Template Dokumen Word
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mb-3">
                        Gunakan template resmi Eduva agar format tabel nomor, pertanyaan, pilihan jawaban, kunci, dan bobot terbaca sempurna oleh sistem.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <a href="{{ route('quizzes.templates.download', 'multiple_choice') }}" class="flex items-center justify-between p-3 bg-white hover:bg-blue-50/70 border border-slate-200 hover:border-blue-300 rounded-lg text-xs font-semibold text-slate-800 transition-colors shadow-xs group">
                            <div class="flex items-center gap-2">
                                <span class="p-1.5 rounded bg-blue-100 text-blue-700 group-hover:bg-blue-200">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15z"/></svg>
                                </span>
                                <span>Template Pilihan Ganda</span>
                            </div>
                            <span class="text-[11px] text-blue-600 font-bold group-hover:translate-x-0.5 transition-transform">&darr; .docx</span>
                        </a>
                        <a href="{{ route('quizzes.templates.download', 'essay') }}" class="flex items-center justify-between p-3 bg-white hover:bg-emerald-50/70 border border-slate-200 hover:border-emerald-300 rounded-lg text-xs font-semibold text-slate-800 transition-colors shadow-xs group">
                            <div class="flex items-center gap-2">
                                <span class="p-1.5 rounded bg-emerald-100 text-emerald-700 group-hover:bg-emerald-200">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15z"/></svg>
                                </span>
                                <span>Template Soal Esai</span>
                            </div>
                            <span class="text-[11px] text-emerald-600 font-bold group-hover:translate-x-0.5 transition-transform">&darr; .docx</span>
                        </a>
                    </div>
                </div>

                <!-- Step 2: Upload File & Select Type -->
                <form method="POST" action="{{ route('quizzes.import.upload', $quiz->id) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="space-y-4">
                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-800 text-[11px] font-bold flex items-center justify-center">2</span>
                            Unggah Dokumen Word yang Sudah Diisi
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Pilih Jenis Soal pada Dokumen</label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="border rounded-xl p-3 flex items-center gap-3 cursor-pointer transition-all" :class="qType === 'multiple_choice' ? 'border-primary ring-2 ring-primary/20 bg-indigo-50/50' : 'border-gray-200 hover:bg-gray-50'">
                                    <input type="radio" name="question_type" value="multiple_choice" x-model="qType" class="sr-only">
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center" :class="qType === 'multiple_choice' ? 'border-primary bg-primary' : 'border-gray-300'">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white" x-show="qType === 'multiple_choice'"></span>
                                    </span>
                                    <div>
                                        <p class="text-xs font-bold text-gray-900">Pilihan Ganda</p>
                                        <p class="text-[10px] text-gray-500">Opsi A-E, Kunci, Pembahasan</p>
                                    </div>
                                </label>

                                <label class="border rounded-xl p-3 flex items-center gap-3 cursor-pointer transition-all" :class="qType === 'essay' ? 'border-primary ring-2 ring-primary/20 bg-indigo-50/50' : 'border-gray-200 hover:bg-gray-50'">
                                    <input type="radio" name="question_type" value="essay" x-model="qType" class="sr-only">
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center" :class="qType === 'essay' ? 'border-primary bg-primary' : 'border-gray-300'">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white" x-show="qType === 'essay'"></span>
                                    </span>
                                    <div>
                                        <p class="text-xs font-bold text-gray-900">Soal Esai</p>
                                        <p class="text-[10px] text-gray-500">Pertanyaan, Pedoman, Bobot</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Berkas Dokumen Word (.docx)</label>
                            <input type="file" name="document" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required class="w-full text-xs text-gray-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 transition-colors border border-gray-300 rounded-xl p-1.5">
                            <p class="text-[11px] text-gray-500 mt-1">Pastikan berkas berformat .docx (maksimal 10MB). Anda akan melihat pratinjau terlebih dahulu sebelum soal disimpan.</p>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3 pt-3 border-t border-gray-100">
                        <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 text-xs font-medium">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-primary hover:bg-primary-dark text-white rounded-lg text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                            <span>Proses & Pratinjau Soal</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div>
</x-app-layout>
