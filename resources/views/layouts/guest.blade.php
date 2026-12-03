<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'EDUVA') }} — Masuk ke Portal</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-slate-900 antialiased bg-[#F8FAFC] min-h-screen flex">

    <!-- Left: Branding & Educational Visual (Hidden on mobile) -->
    <div class="hidden lg:flex lg:w-[46%] flex-col justify-between bg-slate-900 text-white p-12 relative overflow-hidden">
        <div class="relative z-10">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-primary to-cyan-500 flex items-center justify-center text-white shadow-sm">
                    <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                </div>
                <span class="font-extrabold text-xl tracking-tight">EDUVA</span>
            </a>
        </div>

        <div class="relative z-10 max-w-md space-y-6">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-cyan-300 text-xs font-semibold">
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                <span>Learning Management System</span>
            </div>
            <h1 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight">
                Belajar Lebih Cerdas. <br/>Mengajar Lebih Mudah.
            </h1>
            <p class="text-sm text-slate-300 leading-relaxed">
                Satu portal terpadu untuk Administrator, Guru, dan Siswa. Akses kelas, materi, tugas, ujian online terpantau, serta AI Tutor dalam satu akun.
            </p>

            <div class="grid grid-cols-2 gap-3 pt-2">
                <div class="p-3.5 rounded-xl bg-white/5 border border-white/10">
                    <i data-lucide="shield-check" class="w-4 h-4 text-cyan-400 mb-1.5"></i>
                    <p class="text-xs font-semibold">Ujian Terpantau</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Autosave &amp; anti-cheat</p>
                </div>
                <div class="p-3.5 rounded-xl bg-white/5 border border-white/10">
                    <i data-lucide="bot" class="w-4 h-4 text-primary-500 mb-1.5"></i>
                    <p class="text-xs font-semibold">AI Tutor</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Pendamping materi kelas</p>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-xs text-slate-400">
            &copy; {{ date('Y') }} EDUVA LMS.
        </div>
    </div>

    <!-- Right: Auth Form -->
    <div class="flex-1 flex flex-col justify-center items-center py-10 px-4 sm:px-6 lg:px-16">
        <div class="w-full max-w-md">
            <div class="text-center lg:hidden mb-7">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary to-cyan-500 flex items-center justify-center text-white shadow-xs">
                        <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                    </div>
                    <span class="font-extrabold text-2xl text-slate-900 tracking-tight">EDUVA</span>
                </a>
            </div>

            <div class="bg-white p-7 sm:p-9 shadow-card border border-slate-200/80 rounded-2xl w-full">
                {{ $slot }}
            </div>

            <div class="mt-6 text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-primary transition-colors">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>
        </div>
    </div>

</body>
</html>
