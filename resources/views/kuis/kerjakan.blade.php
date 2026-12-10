<!DOCTYPE html>
@php
    $examPolicy = array_replace(\App\Services\ExamMonitoringService::policy($quiz), $examSession?->policy_snapshot ?? []);
    $draftAnswers = is_array($examSession?->draft_answers) ? $examSession->draft_answers : [];
    $initialFlagged = is_array($draftAnswers['_flagged'] ?? null) ? array_values($draftAnswers['_flagged']) : [];
    unset($draftAnswers['_flagged']);
    $essayUploadUrl = route('kuis.essay-media.upload', $quiz->id);
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mengerjakan Ujian: {{ $quiz->title }} - EDUVA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#F8FAFC] text-slate-900 select-none min-h-screen flex flex-col" x-data="examApp()">

    <!-- Topbar Banner Pengawasan -->
    @if($quiz->detect_tab_switch)
    <div class="bg-amber-600 text-white text-center py-2 px-4 text-xs font-semibold shadow-xs z-50 relative flex items-center justify-center gap-2">
        <i data-lucide="shield-alert" class="w-4 h-4 text-amber-100 shrink-0"></i>
        <span>MODE UJIAN TERPANTAU: Deteksi perpindahan tab aktif (Batas: {{ $examPolicy['threshold'] ?? 3 }}x). Meninggalkan halaman ujian akan dicatat otomatis.</span>
    </div>
    @else
    <div class="bg-slate-900 text-white text-center py-2 px-4 text-xs font-medium shadow-xs z-50 relative flex items-center justify-center gap-2">
        <i data-lucide="info" class="w-4 h-4 text-slate-300 shrink-0"></i>
        <span>LEMBAR UJIAN EDUVA: Kerjakan seluruh butir soal dengan teliti dan jujur.</span>
    </div>
    @endif

    @if($isTimedOut)
    <!-- Layar Peringatan Waktu Sudah Habis Sebelumnya -->
    <div class="max-w-md mx-auto my-auto py-12 px-4 w-full text-center">
        <div class="bg-white p-8 rounded-2xl shadow-card border border-slate-200">
            <div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <i data-lucide="clock" class="w-8 h-8"></i>
            </div>
            <h2 class="text-xl font-bold text-slate-900 mb-2">Batas Waktu Ujian Telah Berakhir</h2>
            <p class="text-xs text-slate-600 leading-relaxed mb-6">
                Sesi pengerjaan ujian untuk kuis <strong>{{ $quiz->title }}</strong> telah kedaluwarsa sesuai durasi yang ditentukan oleh guru. Anda tidak dapat lagi mengisi atau mengubah lembar jawaban.
            </p>
            <a href="{{ route('kelas.show', $quiz->course_id) }}" class="eduva-btn-primary w-full">
                Kembali ke Halaman Kelas
            </a>
        </div>
    </div>
    @else

    <!-- ================= 1. KARTU PERSIAPAN MULAI UJIAN ================= -->
    <div class="max-w-2xl mx-auto py-10 px-4 flex-1 flex items-center" x-show="!started" x-cloak>
        <div class="bg-white p-7 sm:p-10 rounded-2xl shadow-card text-center border border-slate-200/80 w-full">
            <div class="w-16 h-16 bg-primary-50 text-primary rounded-2xl flex items-center justify-center mx-auto mb-5">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>

            <h2 class="text-2xl font-bold text-slate-900 mb-1.5">{{ $quiz->title }}</h2>
            <p class="text-xs text-slate-500 mb-6">{{ $quiz->course->title ?? '' }} &bull; {{ $quiz->questions->count() }} Butir Soal</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5 text-left">
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block mb-1">Percobaan</span>
                    <span class="text-sm font-bold text-slate-900">{{ $usedAttempts }} / {{ $settings['max_attempts'] ?? 'Tanpa Batas' }}</span>
                </div>
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block mb-1">Mengulang</span>
                    <span class="text-sm font-bold text-slate-900">{{ $settings['allow_retake'] ? 'Diizinkan' : 'Tidak Diizinkan' }}</span>
                </div>
            </div>

            @if($submissionHistory->isNotEmpty())
            <div class="mb-5 text-left">
                <span class="block text-xs font-semibold text-slate-700 mb-2">Riwayat Percobaan</span>
                <div class="space-y-2">
                    @foreach($submissionHistory as $history)
                    <div class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-white text-xs">
                        <span>Percobaan {{ $history->attempt_number }}{{ $history->is_retake ? ' (Ujian Ulang)' : '' }}</span>
                        <strong>{{ $history->score !== null ? $history->score . ' / 100' : 'Belum dinilai' }}</strong>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Box Durasi & Waktu Ujian -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5 text-left">
                <div class="p-3.5 bg-primary-50/70 rounded-xl border border-primary-100">
                    <span class="text-[11px] font-semibold text-primary-700 uppercase tracking-wider block mb-1">Durasi Ujian</span>
                    <div class="flex items-center gap-2">
                        <i data-lucide="clock" class="w-4 h-4 text-primary shrink-0"></i>
                        <span class="text-sm font-bold text-slate-900">
                            @if(($settings['duration'] ?? null) > 0)
                                {{ intdiv($settings['duration'], 60) > 0 ? intdiv($settings['duration'], 60).' Jam ' : '' }}{{ ($settings['duration'] % 60) > 0 ? ($settings['duration'] % 60).' Menit' : '' }}
                            @else
                                Tanpa Batas Durasi
                            @endif
                        </span>
                    </div>
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block mb-1">Tenggat Waktu</span>
                    <div class="flex items-center gap-2">
                        <i data-lucide="calendar" class="w-4 h-4 text-slate-500 shrink-0"></i>
                        <span class="text-sm font-bold text-slate-800">{{ $settings['deadline'] ? $settings['deadline']->copy()->setTimezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : 'Tidak Dibatasi' }}</span>
                    </div>
                </div>
            </div>

            @if(($settings['duration'] ?? null) && $settings['duration'] > 0)
            <div class="p-3.5 bg-amber-50 rounded-xl border border-amber-200 text-xs text-amber-800 mb-5 text-left flex items-start gap-2.5">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                <div class="leading-relaxed">
                    <strong class="block mb-0.5">Ketentuan Timer Countdown:</strong>
                    Timer pengerjaan <strong>{{ intdiv($settings['duration'], 60) > 0 ? intdiv($settings['duration'], 60).' Jam ' : '' }}{{ ($settings['duration'] % 60) > 0 ? ($settings['duration'] % 60).' Menit' : '' }}</strong> berjalan otomatis di server setelah Anda memulai ujian dan tetap berjalan meskipun halaman di-refresh.
                </div>
            </div>
            @endif

            @if($quiz->description)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200/80 text-xs text-slate-600 mb-5 text-left leading-relaxed">
                <span class="font-bold text-slate-800 block mb-1">Petunjuk Ujian:</span>
                <x-rich-content :content="$quiz->description" class="text-xs text-slate-600" />
            </div>
            @endif

            <p id="monitoring-notice" class="text-xs text-slate-600 my-4 text-left leading-relaxed">
                Saat pengawasan aktif, EDUVA mencatat kehilangan fokus, perubahan visibilitas, fullscreen, dan interaksi sesuai aturan guru. Nama aplikasi lain, URL tab lain, isi clipboard, layar, serta aktivitas perangkat lain tidak direkam. Kehilangan koneksi bukan pelanggaran.
            </p>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-left text-xs text-slate-700 my-3 space-y-1">
                <div><strong>Pengawasan:</strong> {{ $examPolicy['enabled'] ? 'Aktif' : 'Nonaktif' }} &bull; <strong>Fullscreen:</strong> {{ $examPolicy['fullscreen'] ? 'Diperlukan' : 'Opsional' }}</div>
                <div><strong>Batas Perpindahan Tab:</strong> {{ $examPolicy['threshold'] ?? 3 }}x &bull; <strong>Tindakan:</strong> {{ ['warning' => 'Peringatan', 'lock_exam' => 'Kunci Ujian', 'auto_submit' => 'Kumpulkan Otomatis', 'close_exam' => 'Tutup Ujian'][$examPolicy['threshold_action'] ?? 'warning'] ?? 'Peringatan' }}</div>
            </div>

            <label class="flex items-center justify-center gap-2 text-xs font-medium text-slate-700 my-4 cursor-pointer select-none">
                <input type="checkbox" x-model="acknowledged" class="w-4 h-4 rounded text-primary border-slate-300 focus:ring-primary/20">
                <span>Saya memahami aturan dan kebijakan pengawasan ujian.</span>
            </label>

            <button
                aria-describedby="monitoring-notice"
                type="button"
                @click="startExam()"
                :disabled="starting || !acknowledged || {{ $canStartRetake || $isStarted ? 'false' : 'true' }}"
                class="eduva-btn-primary w-full sm:w-auto px-8 py-3"
            >
                <template x-if="!starting">
                    <span class="inline-flex items-center gap-2">
                        <span>Mulai Ujian Sekarang</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </span>
                </template>
                <template x-if="starting">
                    <span>Menyiapkan Sesi Ujian...</span>
                </template>
            </button>
        </div>
    </div>

    <!-- ================= 2. LEMBAR PENGERJAAN SOAL (SINGLE QUESTION) ================= -->
    <div class="w-full flex-1 flex flex-col" x-show="started" x-cloak>
        <!-- Sticky Header Bar -->
        <header class="sm:sticky sm:top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 py-3 px-4 sm:px-8">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-sm text-slate-900 line-clamp-1">{{ $quiz->title }}</h3>
                        <div class="flex items-center gap-2 text-[11px] text-slate-500">
                            <span>Soal <strong x-text="currentIndex + 1">1</strong> dari {{ $quiz->questions->count() }}</span>
                            <span>&bull;</span>
                            <span>Terjawab: <strong class="text-emerald-600" x-text="answeredCount">0</strong>/{{ $quiz->questions->count() }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Indikator Status Penyimpanan -->
                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-medium"
                        :class="{
                            'bg-emerald-50 border-emerald-200 text-emerald-700': saveStatus === 'saved',
                            'bg-primary-50 border-primary-100 text-primary-700': saveStatus === 'saving',
                            'bg-rose-50 border-rose-200 text-rose-700': saveStatus === 'offline'
                        }">
                        <span class="w-2 h-2 rounded-full"
                            :class="{
                                'bg-emerald-500': saveStatus === 'saved',
                                'bg-primary animate-ping': saveStatus === 'saving',
                                'bg-rose-500': saveStatus === 'offline'
                            }"></span>
                        <span x-text="saveStatus === 'saving' ? 'Menyimpan...' : (saveStatus === 'offline' ? 'Offline (tersimpan lokal)' : 'Tersimpan')">Tersimpan</span>
                    </div>

                    <!-- Deteksi Tab Switch Badge -->
                    @if($quiz->detect_tab_switch)
                    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold"
                        :class="violationCount >= threshold ? 'bg-rose-50 border-rose-200 text-rose-700' : (violationCount >= Math.max(1, threshold - 1) ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-amber-50 border-amber-200 text-amber-800')">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        <span>Pindah Tab: <strong x-text="violationCount">0</strong> / <span x-text="threshold">{{ $examPolicy['threshold'] ?? 3 }}</span></span>
                    </div>
                    @endif

                    <!-- Countdown Timer Widget -->
                    <template x-if="hasDuration">
                        <div
                            class="flex items-center gap-2 px-3.5 py-1.5 rounded-xl border text-xs font-mono font-bold shadow-2xs transition-colors"
                            :class="{
                                'bg-slate-900 text-white border-slate-800': remainingSeconds > 300,
                                'bg-amber-100 text-amber-900 border-amber-300': remainingSeconds <= 300 && remainingSeconds > 60,
                                'bg-rose-600 text-white border-rose-700 animate-pulse': remainingSeconds <= 60
                            }"
                        >
                            <i data-lucide="clock" class="w-4 h-4 shrink-0"></i>
                            <span class="tracking-wider text-sm" x-text="timerDisplay">00:00:00</span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Progress Bar -->
            @if($quiz->questions->count() > 0)
            <div class="max-w-7xl mx-auto mt-2.5">
                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-primary transition-all duration-300 rounded-full" :style="'width: ' + Math.round((answeredCount / {{ $quiz->questions->count() }}) * 100) + '%'"></div>
                </div>
            </div>
            @endif
        </header>

        <!-- Konten Utama: Soal Tunggal + Panel Navigasi -->
        <main class="max-w-7xl mx-auto py-6 sm:py-8 px-4 sm:px-8 w-full flex-1">
            <form data-return-url="{{ route('kelas.show', $quiz->course_id) }}" x-ref="examForm" method="POST" action="{{ route('kuis.submit', $quiz->id) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="is_timeout" x-model="isTimeOut">

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Kolom Kiri: Satu Soal Aktif -->
                    <div class="lg:col-span-8 min-w-0 space-y-5 order-2 lg:order-1">
                        @forelse($quiz->questions as $index => $q)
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
                                        :disabled="currentIndex === 0"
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
                                    @if($index < $quiz->questions->count() - 1)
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
                        @empty
                        <div class="bg-white p-8 rounded-2xl shadow-xs border border-slate-200 text-center text-slate-500 text-sm">
                            Belum ada soal untuk kuis ini.
                        </div>
                        @endforelse
                    </div>

                    <!-- Kolom Kanan: Panel Navigasi Nomor Soal -->
                    @if($quiz->questions->count() > 0)
                    <aside class="lg:col-span-4 min-w-0 space-y-4 order-1 lg:order-2 lg:sticky lg:top-24">
                        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-card p-5">
                            <div class="flex items-center justify-between mb-4">
                                <h4 class="font-bold text-sm text-slate-900">Navigasi Soal</h4>
                                <span class="text-xs font-semibold text-slate-500" x-text="answeredCount + ' / ' + totalQuestions + ' Terjawab'"></span>
                            </div>

                            <!-- Grid Nomor Soal -->
                            <div class="grid grid-cols-5 gap-2 mb-5 max-h-40 overflow-y-auto lg:max-h-none">
                                @foreach($quiz->questions as $idx => $navQ)
                                <button
                                    type="button"
                                    @click="goToQuestion({{ $idx }})"
                                    class="h-10 rounded-xl border text-xs font-bold transition-all flex items-center justify-center relative cursor-pointer"
                                    :class="{
                                        'ring-2 ring-primary border-primary bg-primary-50 text-primary-700': currentIndex === {{ $idx }},
                                        'bg-amber-100 border-amber-400 text-amber-900': currentIndex !== {{ $idx }} && isFlagged({{ $navQ->id }}),
                                        'bg-emerald-50 border-emerald-400 text-emerald-800': currentIndex !== {{ $idx }} && !isFlagged({{ $navQ->id }}) && isAnswered({{ $navQ->id }}),
                                        'bg-white border-slate-200 text-slate-600 hover:bg-slate-50': currentIndex !== {{ $idx }} && !isFlagged({{ $navQ->id }}) && !isAnswered({{ $navQ->id }})
                                    }"
                                >
                                    <span>{{ $idx + 1 }}</span>
                                    <span x-show="isFlagged({{ $navQ->id }})" class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-amber-500 border border-white"></span>
                                </button>
                                @endforeach
                            </div>

                            <!-- Legenda Status -->
                            <div class="hidden sm:grid grid-cols-2 gap-2 text-[11px] text-slate-600 pt-3 border-t border-slate-100 mb-5">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 rounded bg-primary-50 border-2 border-primary"></span>
                                    <span>Sedang dibuka</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 rounded bg-emerald-50 border border-emerald-400"></span>
                                    <span>Sudah dijawab</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 rounded bg-amber-100 border border-amber-400"></span>
                                    <span>Ditandai tinjau</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 rounded bg-white border border-slate-300"></span>
                                    <span>Belum dijawab</span>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="submitConfirmModal = true"
                                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition-all flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <i data-lucide="send" class="w-4 h-4"></i>
                                <span>Kumpulkan Ujian</span>
                            </button>
                        </div>
                    </aside>
                    @endif
                </div>
            </form>
        </main>
    </div>
    @endif

    <!-- Modal Konfirmasi Pengumpulan Ujian -->
    <div x-show="submitConfirmModal" class="fixed inset-0 z-[150] flex items-center justify-center bg-slate-900/70 backdrop-blur-xs p-4" style="display: none;" x-transition>
        <div class="bg-white p-6 sm:p-8 rounded-2xl max-w-md w-full shadow-2xl border border-slate-200">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
                <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-1">Konfirmasi Pengumpulan Ujian</h3>
            <p class="text-xs text-slate-500 mb-5">Periksa ringkasan pengerjaan Anda sebelum mengirim jawaban akhir.</p>

            <div class="space-y-2.5 mb-6 text-xs">
                <div class="flex justify-between items-center p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">
                    <span class="font-medium">Soal Terjawab</span>
                    <span class="font-bold text-sm" x-text="answeredCount">0</span>
                </div>
                <div class="flex justify-between items-center p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700">
                    <span class="font-medium">Soal Belum Dijawab</span>
                    <span class="font-bold text-sm" x-text="unansweredCount">0</span>
                </div>
                <div class="flex justify-between items-center p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                    <span class="font-medium">Ditandai untuk Ditinjau</span>
                    <span class="font-bold text-sm" x-text="flaggedCount">0</span>
                </div>
            </div>

            <div class="flex justify-end gap-2.5">
                <button type="button" @click="submitConfirmModal = false" class="eduva-btn-secondary text-xs py-2.5">Periksa Lagi</button>
                <button type="button" @click="confirmManualSubmit()" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                    <span>Ya, Kumpulkan Sekarang</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Overlay Otomatis Saat Waktu Habis -->
    <div x-show="timeOutOverlay" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4" style="display: none;" x-transition>
        <div class="bg-white p-8 rounded-2xl max-w-md w-full text-center shadow-2xl border border-slate-200">
            <div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center mx-auto mb-4 animate-pulse">
                <i data-lucide="clock" class="w-8 h-8"></i>
            </div>
            <h3 class="text-xl font-bold text-slate-900 mb-2">Waktu Ujian Telah Habis!</h3>
            <p class="text-xs text-slate-600 mb-6 leading-relaxed">
                Sistem sedang otomatis mengumpulkan dan menyimpan lembar jawaban Anda ke server...
            </p>
            <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                <div class="bg-rose-600 h-2 rounded-full animate-pulse w-full"></div>
            </div>
        </div>
    </div>

    <div x-show="accessRestriction" x-cloak class="fixed inset-0 z-[250] min-h-screen flex items-center justify-center bg-slate-950/95 p-5 text-center" role="alertdialog" aria-modal="true">
        <div class="max-w-lg w-full rounded-3xl border border-white/10 bg-white p-8 shadow-2xl">
            <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl"
                :class="accessRestriction === 'locked' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700'">
                <i data-lucide="shield-alert" class="h-8 w-8"></i>
            </div>
            <h2 class="text-xl font-extrabold text-slate-900" x-text="accessRestriction === 'locked' ? 'Ujian Dikunci' : 'Akses Ujian Dihentikan'"></h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">Batas perpindahan tab telah tercapai. Jawaban tersimpan terakhir tetap aman.</p>
            <p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs text-slate-700">
                Percobaan {{ $examSession?->attempt_number ?? 1 }} &bull;
                Pelanggaran <strong x-text="violationCount"></strong> / <strong x-text="threshold"></strong>
            </p>
            <template x-if="accessRestriction === 'closed' && allowResumeAfterThreshold">
                <button type="button" @click="resumeAfterClose()" :disabled="resumingExam" class="eduva-btn-primary mt-5 w-full justify-center">
                    <span x-text="resumingExam ? 'Membuka kembali ujian...' : 'Kembali ke Soal'"></span>
                </button>
            </template>
            <p x-show="accessRestriction === 'locked' || !allowResumeAfterThreshold" class="mt-5 text-xs font-medium text-slate-600">
                Akses dihentikan oleh kebijakan ujian. Hubungi guru untuk meminta peninjauan atau membuka kembali sesi.
            </p>
            <a href="{{ route('kelas.show', $quiz->course_id) }}" class="mt-4 inline-flex text-xs font-semibold text-primary hover:underline">Kembali ke kelas</a>
        </div>
    </div>

    <!-- Modal Peringatan Pelanggaran Deteksi Pindah Tab -->
    <div x-show="violationModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/70 backdrop-blur-xs p-4" style="display: none;" x-transition>
        <div class="bg-white p-6 sm:p-8 rounded-2xl max-w-md w-full text-center shadow-2xl border border-slate-200">
            <div class="w-14 h-14 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <i data-lucide="alert-triangle" class="w-7 h-7"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-2">Peringatan Perpindahan Halaman</h3>
            <p class="text-xs text-slate-600 mb-3 leading-relaxed">
                Perhatian! Sistem mendeteksi bahwa Anda meninggalkan halaman ujian. Aktivitas ini telah dicatat.
            </p>
            <div class="p-3.5 bg-rose-50 rounded-xl border border-rose-200 text-xs text-rose-800 mb-5 text-left space-y-1">
                <div><strong>Perpindahan Tab:</strong> <span x-text="violationCount">0</span> dari batas <span x-text="threshold">{{ $examPolicy['threshold'] ?? 3 }}</span>x</div>
                <p class="text-[11px]" x-show="violationCount >= Math.max(1, threshold - 1) && violationCount < threshold">
                    Peringatan: Anda mendekati batas maksimal perpindahan tab.
                </p>
                <p class="text-[11px] font-bold" x-show="violationCount >= threshold">
                    Batas perpindahan tab telah tercapai.
                </p>
                <p class="text-[11px] text-rose-700" x-text="violationMessage"></p>
            </div>
            <button type="button" @click="dismissViolation()" class="w-full px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors cursor-pointer">
                Saya Mengerti, Kembali ke Ujian
            </button>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('examApp', () => ({
                started: {{ $isStarted ? 'true' : 'false' }},
                starting: false,
                resumingExam: false,
                attemptSessionId: {{ $examSession?->id ?? 'null' }},
                accessRestriction: {{ Js::from($examSession?->access_restriction) }},
                allowResumeAfterThreshold: {{ ($examPolicy['allow_resume_after_threshold'] ?? false) ? 'true' : 'false' }},
                acknowledged: false,
                detectTabSwitch: {{ $quiz->detect_tab_switch ? 'true' : 'false' }},
                threshold: {{ (int) ($examPolicy['threshold'] ?? 3) }},
                hasDuration: {{ ($settings['duration'] ?? null) && $settings['duration'] > 0 ? 'true' : 'false' }},
                remainingSeconds: {{ $remainingSeconds >= 0 ? $remainingSeconds : 0 }},
                isTimeOut: false,
                timeOutOverlay: false,
                submitConfirmModal: false,
                quizId: {{ $quiz->id }},
                currentIndex: 0,
                totalQuestions: {{ $quiz->questions->count() }},
                questionIds: @json($quiz->questions->pluck('id')->values()),
                answers: @json($draftAnswers ?: new stdClass()),
                flagged: @json($initialFlagged),
                saveStatus: 'saved',
                _autosaveTimer: null,
                violationModal: false,
                violationMessage: '',
                violationCount: {{ (int) ($examSession?->violation_count ?? 0) }},
                lastViolationTime: 0,
                timerInterval: null,

                get storageKey() {
                    return `eduva_exam_draft_${this.quizId}_${this.attemptSessionId || 'pending'}`;
                },

                get answeredCount() {
                    return this.questionIds.filter(id => this.isAnswered(id)).length;
                },

                get unansweredCount() {
                    return Math.max(0, this.totalQuestions - this.answeredCount);
                },

                get flaggedCount() {
                    return this.flagged.length;
                },

                init() {
                    // Restore unsynced local draft if newer/present
                    try {
                        const localRaw = sessionStorage.getItem(this.storageKey);
                        if (localRaw) {
                            const parsed = JSON.parse(localRaw);
                            if (parsed && typeof parsed === 'object') {
                                this.answers = { ...this.answers, ...(parsed.answers || {}) };
                                if (Array.isArray(parsed.flagged)) {
                                    this.flagged = parsed.flagged;
                                }
                            }
                        }
                    } catch (e) {}

                    window.addEventListener('online', () => {
                        if (this.started) {
                            this.persistAutosave();
                        }
                    });

                    if (this.started) {
                        this.startMonitoring();
                    }
                },

                isAnswered(qId) {
                    const val = this.answers[qId];
                    if (val === undefined || val === null) return false;
                    const str = String(val).trim();
                    if (str === '') return false;
                    if (/<img\b/i.test(str)) return true;
                    const plain = str.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, '').trim();
                    return plain.length > 0;
                },

                isFlagged(qId) {
                    return this.flagged.includes(Number(qId));
                },

                toggleFlag(qId) {
                    const id = Number(qId);
                    if (this.flagged.includes(id)) {
                        this.flagged = this.flagged.filter(item => item !== id);
                    } else {
                        this.flagged = [...this.flagged, id];
                    }
                    this.queueAutosave();
                },

                goToQuestion(index) {
                    if (index >= 0 && index < this.totalQuestions) {
                        this.currentIndex = index;
                        this.persistAutosave();
                    }
                },

                prevQuestion() {
                    this.goToQuestion(this.currentIndex - 1);
                },

                nextQuestion() {
                    this.goToQuestion(this.currentIndex + 1);
                },

                setMcqAnswer(qId, optionId) {
                    this.answers[qId] = String(optionId);
                    this.queueAutosave(true);
                },

                setEssayAnswer(qId, html) {
                    this.answers[qId] = html;
                    this.queueAutosave(false);
                },

                queueAutosave(immediate = false) {
                    try {
                        sessionStorage.setItem(this.storageKey, JSON.stringify({
                            answers: this.answers,
                            flagged: this.flagged,
                        }));
                    } catch (e) {}

                    this.saveStatus = navigator.onLine ? 'saving' : 'offline';
                    clearTimeout(this._autosaveTimer);
                    this._autosaveTimer = setTimeout(() => {
                        this.persistAutosave();
                    }, immediate ? 150 : 600);
                },

                async persistAutosave() {
                    if (!this.started) return;
                    if (!navigator.onLine) {
                        this.saveStatus = 'offline';
                        return;
                    }

                    this.saveStatus = 'saving';
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                    try {
                        const res = await fetch(`/kuis/${this.quizId}/autosave`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                answers: this.answers,
                                flagged: this.flagged,
                            }),
                        });

                        if (res.ok) {
                            this.saveStatus = 'saved';
                        } else if (res.status === 409) {
                            this.saveStatus = 'saved';
                        } else {
                            this.saveStatus = 'offline';
                        }
                    } catch (e) {
                        this.saveStatus = 'offline';
                    }
                },

                confirmManualSubmit() {
                    this.submitConfirmModal = false;
                    try { sessionStorage.removeItem(this.storageKey); } catch (e) {}
                    if (this.$refs.examForm) {
                        this.$refs.examForm.submit();
                    }
                },

                startExam() {
                    if (!this.acknowledged) return;
                    @if($examPolicy['fullscreen'])
                    document.documentElement.requestFullscreen?.().catch(() => {});
                    @endif
                    this.starting = true;
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                    fetch(`/kuis/${this.quizId}/start`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.starting = false;
                        if (data.status === 'success') {
                            this.attemptSessionId = data.session_id;
                            this.started = true;
                            if (data.remaining_seconds >= 0) {
                                this.remainingSeconds = data.remaining_seconds;
                            }
                            this.startMonitoring();
                        } else {
                            alert(data.message || 'Gagal memulai ujian.');
                        }
                    })
                    .catch(err => {
                        this.starting = false;
                        console.error('Error starting exam:', err);
                        alert('Sesi belum dimulai. Periksa koneksi dan coba kembali.');
                    });
                },

                async resumeAfterClose() {
                    if (this.resumingExam) return;
                    this.resumingExam = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const response = await fetch(`/kuis/${this.quizId}/monitoring/resume`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                        });
                        const result = await response.json();
                        if (!response.ok) throw new Error(result.message || 'Ujian belum dapat dilanjutkan.');
                        this.accessRestriction = null;
                        this._monitorStarted = false;
                        await this.startMonitoring();
                    } catch (error) {
                        alert(error.message || 'Ujian belum dapat dilanjutkan.');
                    } finally {
                        this.resumingExam = false;
                    }
                },

                async startMonitoring() {
                    const ready = await window.monitorExam(this).catch(() => { this._monitorStarted = false; return false; });
                    if (ready && this.hasDuration) this.initCountdownTimer();
                },

                initCountdownTimer() {
                    if (this.timerInterval) clearInterval(this.timerInterval);

                    this.timerInterval = setInterval(() => {
                        if (this.remainingSeconds > 0) {
                            this.remainingSeconds--;
                        } else {
                            clearInterval(this.timerInterval);
                            this.triggerAutoSubmit();
                        }
                    }, 1000);
                },

                triggerAutoSubmit() {
                    if (window.finishExam) window.finishExam(true);
                },

                get timerDisplay() {
                    const sec = Math.max(0, this.remainingSeconds);
                    const hours = Math.floor(sec / 3600);
                    const minutes = Math.floor((sec % 3600) / 60);
                    const seconds = sec % 60;

                    const pad = (n) => String(n).padStart(2, '0');

                    if (hours > 0) {
                        return `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
                    } else {
                        return `${pad(minutes)}:${pad(seconds)}`;
                    }
                },

                dismissViolation() {
                    this.violationModal = false;
                }
            }))
        })
    </script>
</body>
</html>
