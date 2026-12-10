<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EDUVA — Belajar Lebih Cerdas. Mengajar Lebih Mudah.</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Prevent dark mode FOUC -->
    <script>
        (function () {
            try {
                const theme = localStorage.getItem('eduva-theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (theme === 'dark' || (!theme && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-slate-900 dark:text-slate-100 bg-white dark:bg-slate-950 min-h-screen flex flex-col" x-data="{ mobileMenu: false }">

    <!-- 1. Navbar -->
    <header class="sticky top-0 z-50 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-slate-200/80 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 bg-gradient-to-br from-primary to-cyan-500 rounded-xl flex items-center justify-center text-white shadow-xs">
                        <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                    </div>
                    <span class="font-extrabold text-xl tracking-tight text-slate-900 dark:text-white">EDUVA</span>
                </a>

                <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-600">
                    <a href="#beranda" class="hover:text-primary transition-colors">Beranda</a>
                    <a href="#fitur" class="hover:text-primary transition-colors">Fitur</a>
                    <a href="#tentang" class="hover:text-primary transition-colors">Tentang</a>
                </nav>

                <div class="hidden md:flex items-center gap-3">
                    <button
                        type="button"
                        @click="$store.theme.toggle()"
                        :title="$store.theme.dark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                        aria-label="Toggle dark mode"
                        class="p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    >
                        <svg x-show="!$store.theme.dark" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                        <svg x-show="$store.theme.dark" x-cloak class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </button>
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('dashboard') }}" class="eduva-btn-primary">
                                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                <span>Buka Dashboard</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">
                                Login
                            </a>
                            <a href="{{ route('login') }}" class="eduva-btn-primary">
                                <span>Mulai Belajar</span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                        @endauth
                    @endif
                </div>

                <div class="flex md:hidden items-center gap-1.5">
                    <button
                        type="button"
                        @click="$store.theme.toggle()"
                        :title="$store.theme.dark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                        aria-label="Toggle dark mode"
                        class="p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                    >
                        <svg x-show="!$store.theme.dark" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                        <svg x-show="$store.theme.dark" x-cloak class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </button>
                    <button type="button" @click="mobileMenu = !mobileMenu" class="p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Menu">
                        <i data-lucide="menu" class="w-5 h-5" x-show="!mobileMenu"></i>
                        <i data-lucide="x" class="w-5 h-5" x-show="mobileMenu" x-cloak></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div x-show="mobileMenu" x-cloak x-transition class="md:hidden border-t border-slate-100 bg-white px-4 py-4 space-y-3">
            <a href="#beranda" @click="mobileMenu = false" class="block py-2 text-sm font-medium text-slate-700">Beranda</a>
            <a href="#fitur" @click="mobileMenu = false" class="block py-2 text-sm font-medium text-slate-700">Fitur</a>
            <a href="#tentang" @click="mobileMenu = false" class="block py-2 text-sm font-medium text-slate-700">Tentang</a>
            <div class="pt-2 border-t border-slate-100 flex flex-col gap-2">
                @auth
                    <a href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('dashboard') }}" class="eduva-btn-primary w-full">Buka Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="eduva-btn-secondary w-full">Login</a>
                    <a href="{{ route('login') }}" class="eduva-btn-primary w-full">Mulai Belajar</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- 2. Hero Section -->
    <section id="beranda" class="bg-gradient-to-b from-slate-50 via-white to-white dark:from-slate-950 dark:via-slate-950 dark:to-slate-900 pt-14 pb-20 lg:pt-20 lg:pb-24 border-b border-slate-100 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-primary-50 dark:bg-blue-950/60 border border-primary-100 dark:border-blue-800/60 text-primary-700 dark:text-blue-300 text-xs font-semibold mb-6">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-cyan-600 dark:text-cyan-400"></i>
                    <span>Platform LMS Modern Berbasis AI untuk Sekolah &amp; Institusi</span>
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-[1.12]">
                    Belajar Lebih Cerdas. <br class="hidden sm:inline" />
                    <span class="text-primary dark:text-blue-400">Mengajar Lebih Mudah.</span>
                </h1>

                <p class="mt-5 text-base sm:text-lg text-slate-600 dark:text-slate-300 max-w-2xl mx-auto leading-relaxed">
                    EDUVA menyatukan manajemen kelas, materi pembelajaran, tugas, ujian online dengan pengawasan aktif, analitik nilai, dan AI Tutor kontekstual dalam satu platform yang bersih dan cepat.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row justify-center gap-3.5">
                    @auth
                        <a href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('dashboard') }}" class="eduva-btn-primary px-6 py-3 text-base">
                            <span>Masuk ke Dashboard</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="eduva-btn-primary px-6 py-3 text-base">
                            <i data-lucide="log-in" class="w-4 h-4"></i>
                            <span>Login ke Portal</span>
                        </a>
                    @endauth
                    <a href="#fitur" class="eduva-btn-secondary px-6 py-3 text-base">
                        <i data-lucide="compass" class="w-4 h-4 text-primary"></i>
                        <span>Jelajahi Fitur</span>
                    </a>
                </div>
            </div>

            <!-- Visual Preview Dashboard EDUVA -->
            <div class="mt-14 max-w-5xl mx-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-dropdown overflow-hidden">
                <div class="h-10 bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between px-4">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400">eduva.lms / dashboard</span>
                    <span class="w-12"></span>
                </div>
                <div class="p-5 sm:p-8 bg-slate-50/50 dark:bg-slate-950/70 grid grid-cols-1 md:grid-cols-12 gap-5">
                    <!-- Mini Sidebar -->
                    <div class="hidden md:block md:col-span-3 bg-white rounded-xl border border-slate-200/80 p-4 space-y-2.5">
                        <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                            <div class="w-6 h-6 rounded-lg bg-primary flex items-center justify-center text-white text-xs font-bold">E</div>
                            <span class="text-xs font-bold text-slate-800">EDUVA LMS</span>
                        </div>
                        <div class="flex items-center gap-2 px-2.5 py-2 rounded-lg bg-primary-50 text-primary-700 text-xs font-semibold">
                            <i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span>
                        </div>
                        <div class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-slate-500 text-xs">
                            <i data-lucide="book-open" class="w-3.5 h-3.5"></i><span>Kelas &amp; Materi</span>
                        </div>
                        <div class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-slate-500 text-xs">
                            <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i><span>Ujian Online</span>
                        </div>
                        <div class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-slate-500 text-xs">
                            <i data-lucide="bot" class="w-3.5 h-3.5"></i><span>AI Tutor</span>
                        </div>
                    </div>

                    <!-- Mini Main Area -->
                    <div class="md:col-span-9 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div class="bg-white rounded-xl border border-slate-200/80 p-4">
                                <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                                    <span>Kelas Aktif</span>
                                    <i data-lucide="book-marked" class="w-4 h-4 text-primary"></i>
                                </div>
                                <p class="text-xl font-bold text-slate-900">12 IPA A</p>
                                <p class="text-[11px] text-emerald-600 font-medium mt-0.5">Terhubung &amp; Sinkron</p>
                            </div>
                            <div class="bg-white rounded-xl border border-slate-200/80 p-4">
                                <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                                    <span>Monitoring Ujian</span>
                                    <i data-lucide="shield-check" class="w-4 h-4 text-cyan-600"></i>
                                </div>
                                <p class="text-xl font-bold text-slate-900">Live</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Autosave &amp; Timeline</p>
                            </div>
                            <div class="bg-white rounded-xl border border-slate-200/80 p-4">
                                <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                                    <span>Rekap Nilai</span>
                                    <i data-lucide="bar-chart-3" class="w-4 h-4 text-primary"></i>
                                </div>
                                <p class="text-xl font-bold text-slate-900">Otomatis</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Ekspor Excel &amp; PDF</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl border border-slate-200/80 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center shrink-0">
                                    <i data-lucide="sparkles" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-900">AI Tutor &amp; Question Generator</p>
                                    <p class="text-xs text-slate-500">Bantu guru menyusun soal dari dokumen &amp; dampingi siswa memahami materi pertemuan.</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-lg bg-primary-50 text-primary-700 text-xs font-semibold shrink-0">Terintegrasi</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Platform Overview -->
    <section id="tentang" class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 space-y-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-primary">Tentang EDUVA</span>
                    <h2 class="text-3xl font-bold text-slate-900 tracking-tight">Sistem Pembelajaran Digital Terpadu untuk Seluruh Ekosistem Sekolah</h2>
                    <p class="text-slate-600 leading-relaxed">
                        EDUVA dirancang untuk mengurangi beban administratif guru dan memberikan ruang belajar yang fokus bagi siswa. Mulai dari penempatan kelas oleh administrator, distribusi materi terstruktur per pertemuan, hingga ujian online dengan navigasi soal yang nyaman dan pengawasan transparan.
                    </p>
                </div>
                <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/70">
                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-primary flex items-center justify-center mb-3">
                            <i data-lucide="users" class="w-5 h-5"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm">Satu Portal Tiga Peran</h3>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">Login terpadu menggunakan NIM, NIP, atau akun Admin dengan hak akses terisolasi.</p>
                    </div>
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/70">
                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-cyan-600 flex items-center justify-center mb-3">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm">Evaluasi Terpantau &amp; Adil</h3>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">Timer server, autosave jawaban, serta monitoring perpindahan tab yang terukur.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Feature Highlights -->
    <section id="fitur" class="py-20 bg-slate-50 border-y border-slate-200/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-primary">Fitur Utama</span>
                <h2 class="text-3xl font-bold text-slate-900 mt-2">Dirancang untuk Kebutuhan Kelas Nyata</h2>
                <p class="text-slate-600 mt-3 text-sm sm:text-base">Setiap fitur terhubung langsung dengan alur akademik sekolah.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="eduva-card p-6">
                    <div class="w-11 h-11 rounded-xl bg-primary-50 text-primary flex items-center justify-center mb-4">
                        <i data-lucide="folder-kanban" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base">Manajemen Kelas</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Kelola rombel, tahun ajaran, mata pelajaran, peserta kelas, dan kode undangan dengan mudah.</p>
                </div>

                <div class="eduva-card p-6">
                    <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center mb-4">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base">Materi Pembelajaran</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Susun materi per pertemuan dalam bentuk dokumen, artikel, video pembelajaran, maupun pengantar sesi.</p>
                </div>

                <div class="eduva-card p-6">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
                        <i data-lucide="file-check-2" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base">Tugas &amp; Pengumpulan</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Pantau status pengumpulan tepat waktu atau terlambat, lengkap dengan penilaian dan umpan balik guru.</p>
                </div>

                <div class="eduva-card p-6">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
                        <i data-lucide="monitor-check" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base">Ujian Online Terpantau</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Navigasi soal satu per satu, dukungan teks &amp; gambar pada soal maupun opsi, serta monitoring perpindahan tab.</p>
                </div>

                <div class="eduva-card p-6">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-4">
                        <i data-lucide="bot" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base">AI Tutor Kontekstual</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Siswa dapat bertanya dan berlatih soal langsung berdasarkan materi pertemuan yang sedang diikuti.</p>
                </div>

                <div class="eduva-card p-6">
                    <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center mb-4">
                        <i data-lucide="bar-chart-2" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base">Analitik Pembelajaran</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">Rekap presensi, bobot nilai tugas dan ujian, sebaran predikat, hingga laporan akademik 360° siap ekspor.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. AI Capabilities -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-cyan-600">Kapabilitas Kecerdasan Buatan</span>
                <h2 class="text-3xl font-bold text-slate-900 mt-2">Asisten Cerdas untuk Guru &amp; Siswa</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="p-6 rounded-2xl border border-slate-200 bg-white hover:border-primary/40 transition-colors">
                    <i data-lucide="message-square-code" class="w-6 h-6 text-primary mb-3"></i>
                    <h3 class="font-bold text-slate-900 text-sm">AI Tutor</h3>
                    <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Pendamping belajar interaktif 5 mode yang memahami konteks materi pertemuan siswa.</p>
                </div>

                <div class="p-6 rounded-2xl border border-slate-200 bg-white hover:border-primary/40 transition-colors">
                    <i data-lucide="wand-2" class="w-6 h-6 text-cyan-600 mb-3"></i>
                    <h3 class="font-bold text-slate-900 text-sm">AI Question Generator</h3>
                    <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Ekstrak materi PDF, Word, atau PowerPoint menjadi soal pilihan ganda dan esai siap edit.</p>
                </div>

                <div class="p-6 rounded-2xl border border-slate-200 bg-white hover:border-primary/40 transition-colors">
                    <i data-lucide="file-pen-line" class="w-6 h-6 text-primary mb-3"></i>
                    <h3 class="font-bold text-slate-900 text-sm">AI Essay Grading Assistant</h3>
                    <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Mendukung evaluasi jawaban uraian siswa dengan pembahasan dan kriteria penilaian terstruktur.</p>
                </div>

                <div class="p-6 rounded-2xl border border-slate-200 bg-white hover:border-primary/40 transition-colors">
                    <i data-lucide="align-left" class="w-6 h-6 text-cyan-600 mb-3"></i>
                    <h3 class="font-bold text-slate-900 text-sm">AI Material Summarizer</h3>
                    <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Ubah dokumen ajar yang panjang menjadi ringkasan poin inti yang mudah dipelajari siswa.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. How It Works -->
    <section class="py-20 bg-slate-50 border-t border-slate-200/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-primary">Cara Kerja</span>
                <h2 class="text-3xl font-bold text-slate-900 mt-2">Mulai dalam 4 Langkah Sederhana</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="eduva-card p-6 relative">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-primary text-white font-bold text-sm mb-4">1</span>
                    <h3 class="font-bold text-slate-900 text-sm">Guru Membuat Kelas</h3>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">Guru menyiapkan mata pelajaran dan mendapatkan kode undangan kelas otomatis.</p>
                </div>
                <div class="eduva-card p-6 relative">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-primary text-white font-bold text-sm mb-4">2</span>
                    <h3 class="font-bold text-slate-900 text-sm">Siswa Bergabung via Kode</h3>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">Siswa masuk dengan NIM dan langsung bergabung menggunakan kode kelas.</p>
                </div>
                <div class="eduva-card p-6 relative">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-primary text-white font-bold text-sm mb-4">3</span>
                    <h3 class="font-bold text-slate-900 text-sm">Bagikan Materi &amp; Ujian</h3>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">Guru mengunggah modul, presensi, tugas, dan ujian dengan editor soal lengkap.</p>
                </div>
                <div class="eduva-card p-6 relative">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-primary text-white font-bold text-sm mb-4">4</span>
                    <h3 class="font-bold text-slate-900 text-sm">Belajar &amp; Kerjakan Tugas</h3>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">Siswa belajar bersama AI Tutor, mengerjakan ujian, dan memantau progres nilai.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 7. CTA Section -->
    <section class="py-16 bg-white border-t border-slate-200/70">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="rounded-2xl bg-slate-900 text-white p-8 sm:p-12 shadow-card">
                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Siap Mengelola Kelas dan Ujian dengan Lebih Terstruktur?</h2>
                <p class="text-slate-300 text-sm sm:text-base mt-3 max-w-xl mx-auto">
                    Masuk ke portal EDUVA menggunakan akun NIM, NIP, atau Administrator institusi Anda.
                </p>
                <div class="mt-7 flex justify-center gap-3">
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-primary hover:bg-primary-hover text-white font-semibold text-sm transition-colors">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span>Masuk ke Portal EDUVA</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. Footer -->
    <footer class="bg-slate-50 border-t border-slate-200 py-8 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-500">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 bg-primary rounded-lg flex items-center justify-center text-white font-bold text-xs">E</div>
                <span class="font-bold text-slate-800">EDUVA LMS</span>
                <span>&bull; Platform Pembelajaran Terpadu</span>
            </div>
            <p>&copy; {{ date('Y') }} EDUVA. Seluruh hak cipta dilindungi.</p>
        </div>
    </footer>

</body>
</html>
