<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Eduva') }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @include('layouts.partials.theme-init')

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 overflow-x-hidden" x-data="workspace" @keydown.window="shortcut($event)">
    <x-toast-notification />
    <div class="flex h-screen overflow-hidden">
        
        <!-- Mobile sidebar backdrop -->
        <div x-show="sidebarOpen" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-[1px] lg:hidden" @click="sidebarOpen = false"></div>

        <!-- Sidebar -->
        <aside id="navigation" aria-label="Navigasi utama" x-ref="navigation" x-cloak :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', compact && 'is-compact']" class="fixed inset-y-0 left-0 z-50 w-64 bg-white dark:bg-slate-900 border-r border-slate-200/80 dark:border-slate-800 transition-transform duration-300 lg:static lg:z-auto lg:translate-x-0 flex flex-col shadow-lg lg:shadow-none">
            <div class="flex items-center justify-between h-16 px-5 border-b border-slate-200/80 dark:border-slate-800">
                <a href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-primary flex items-center justify-center text-white font-bold text-base shadow-xs">
                        <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                    </div>
                    <span class="font-bold text-lg tracking-tight text-slate-900 dark:text-white">EDUVA</span>
                </a>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        @click="$store.theme.toggle()"
                        :title="$store.theme.dark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                        aria-label="Toggle dark mode"
                        class="p-1.5 rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    >
                        <svg x-show="!$store.theme.dark" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                        <svg x-show="$store.theme.dark" x-cloak class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </button>
                    <button type="button" @click="toggleWidth()" class="hidden lg:block p-1.5 rounded-lg hover:bg-gray-100" :aria-expanded="!compact" aria-controls="navigation" :title="compact ? 'Perluas menu' : 'Ringkas menu'" :aria-label="compact ? 'Perluas menu' : 'Ringkas menu'">
                        <i data-lucide="panel-left" class="w-4 h-4"></i>
                    </button>
                    <button aria-label="Tutup menu" @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div class="sidebar-links flex-1 overflow-y-auto py-4 px-3 space-y-1">
                <button type="button" @click="openSearch()" title="Cari menu (Ctrl+K)" aria-label="Cari menu" class="flex items-center gap-2 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 mb-4">
                    <i data-lucide="search" class="w-4 h-4"></i><span>Cari menu</span><kbd class="ml-auto text-xs">Ctrl K</kbd>
                </button>
                @if(Auth::user()->role === 'admin')
                    <!-- MENU KHUSUS ADMINISTRATOR (Pusat Pengelolaan & Monitoring) -->
                    <p class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">Utama</p>

                    <!-- 1. Dashboard Admin -->
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.index') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.index') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        Dashboard
                    </a>

                    <!-- Section: Pengguna -->
                    <p class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider mt-4 mb-2">Pengguna</p>
                    <a href="{{ route('admin.users.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.users.index') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.users.index') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        Manajemen Pengguna
                    </a>
                    <a href="{{ route('admin.users.import') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.users.import*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.users.import*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        Import Pengguna
                    </a>

                    <!-- Section: Manajemen Akademik -->
                    <p class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider mt-4 mb-2">Manajemen Akademik</p>
                    <a href="{{ route('admin.academic.classes.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.academic.classes.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.academic.classes.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        Manajemen Kelas
                    </a>
                    <a href="{{ route('admin.academic.students.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.academic.students.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.academic.students.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        Penempatan Siswa
                    </a>
                    <a href="{{ route('admin.academic.years.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.academic.years.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.academic.years.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        Tahun Ajaran
                    </a>
                    <a href="{{ route('admin.academic.monitoring.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.academic.monitoring.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.academic.monitoring.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        Monitoring Akademik
                    </a>

                    <!-- Section: Pengawasan Kursus & Sistem -->
                    <p class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider mt-4 mb-2">Sistem & Keamanan</p>
                    <a href="{{ route('admin.courses.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.courses.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.courses.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        Monitoring Kelas Guru
                    </a>
                    <a href="{{ route('admin.security') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.security') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.security') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        Keamanan Akun
                    </a>
                    <a href="{{ route('admin.logs') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.logs') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.logs') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Log Aktivitas
                    </a>
                    <a href="{{ route('admin.settings') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('admin.settings') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('admin.settings') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        Pengaturan Sistem
                    </a>
                @else
                    <!-- MENU PEMBELAJARAN (Guru & Siswa) -->
                    <p class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">Pembelajaran</p>
                    <a href="{{ route('dashboard') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('dashboard') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-5 h-5 mr-3 {{ request()->routeIs('dashboard') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                        Dashboard
                    </a>

                    <a href="{{ route('study.index') }}" class="flex items-center px-4 py-2.5 text-sm rounded-xl {{ request()->routeIs('study.*') ? 'bg-primary-50 text-primary font-semibold' : 'text-gray-500 hover:bg-gray-50' }}">
                        <i data-lucide="book-open-check" class="w-4 h-4 mr-3"></i>
                        {{ Auth::user()->role === 'guru' ? 'Analisis Kelas AI' : 'Belajar AI' }}
                    </a>
                    <a href="{{ route('kelas.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('kelas.*') || request()->routeIs('quizzes.*') || request()->routeIs('assignments.*') || request()->routeIs('attendances.*') || request()->routeIs('materials.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-5 h-5 mr-3 {{ request()->routeIs('kelas.*') || request()->routeIs('quizzes.*') || request()->routeIs('assignments.*') || request()->routeIs('attendances.*') || request()->routeIs('materials.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        {{ Auth::user()->role === 'guru' ? 'Kelas Saya' : 'Daftar Kelas' }}
                    </a>

                    @if(Auth::user()->role === 'guru')
                    <!-- REKAPITULASI AKADEMIK GURU -->
                    <p class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider mt-4 mb-2">Rekapitulasi Akademik</p>
                    
                    <a href="{{ route('teacher.academic.attendance.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('teacher.academic.attendance.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-5 h-5 mr-3 {{ request()->routeIs('teacher.academic.attendance.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                        Absensi Siswa
                    </a>

                    <a href="{{ route('teacher.academic.grades.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('teacher.academic.grades.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-5 h-5 mr-3 {{ request()->routeIs('teacher.academic.grades.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        Rekap Nilai
                    </a>

                    <a href="{{ route('teacher.academic.assignments.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('teacher.academic.assignments.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-5 h-5 mr-3 {{ request()->routeIs('teacher.academic.assignments.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Rekap Tugas
                    </a>

                    <a href="{{ route('teacher.academic.exams.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('teacher.academic.exams.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-5 h-5 mr-3 {{ request()->routeIs('teacher.academic.exams.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        Rekap Ujian
                    </a>

                    <a href="{{ route('teacher.academic.reports.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('teacher.academic.reports.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-5 h-5 mr-3 {{ request()->routeIs('teacher.academic.reports.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        Laporan Siswa
                    </a>
                    @endif

                    @if(Auth::user()->role === 'siswa')
                    <a href="{{ route('ai-tutor.index') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('ai-tutor.*') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-5 h-5 mr-3 {{ request()->routeIs('ai-tutor.*') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        AI Tutor
                    </a>
                    @endif

                    <!-- Section: Akun & Keamanan -->
                    <p class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider mt-4 mb-2">Akun Saya</p>
                    <a href="{{ route('password.edit') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('password.edit') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('password.edit') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                        Ganti Password
                    </a>
                    <a href="{{ route('profile.edit') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-xl {{ request()->routeIs('profile.edit') ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-slate-900 transition-colors' }}">
                        <svg class="w-4 h-4 mr-3 {{ request()->routeIs('profile.edit') ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        Profil Akun
                    </a>
                @endif
            </div>

            <!-- User Menu in Sidebar -->
            <div class="border-t border-gray-200 p-3">
                <div class="flex items-center justify-between p-2 rounded-xl hover:bg-gray-50 transition-colors">
                    <a href="{{ route('profile.edit') }}" class="flex items-center min-w-0 flex-1 mr-2 group" title="Pengaturan Profil">
                        <div class="w-9 h-9 rounded-full bg-primary-50 text-primary font-bold text-sm flex items-center justify-center shrink-0 group-hover:bg-primary group-hover:text-white transition-colors">
                            {{ substr(Auth::user()->name, 0, 1) }}
                        </div>
                        <div class="ml-3 min-w-0">
                            <p class="text-sm font-medium text-slate-900 truncate group-hover:text-primary transition-colors">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-gray-500 capitalize">{{ Auth::user()->role === 'guru' ? 'Tenaga Pengajar' : (Auth::user()->role === 'admin' ? 'Administrator' : 'Siswa') }}</p>
                        </div>
                    </a>
                    <div class="flex items-center gap-1 shrink-0">
                        <a href="{{ route('password.edit') }}" class="p-1.5 text-gray-500 hover:text-primary hover:bg-primary-50/60 rounded-lg transition-colors" title="Ganti Password Akun">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="p-1.5 text-gray-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Keluar">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>
        <dialog x-ref="search" @keydown.escape.stop.prevent="$el.close()" aria-label="Cari menu" class="mx-auto mt-[12vh] w-[min(92vw,30rem)] bg-white text-gray-900 rounded-2xl shadow-xl backdrop:bg-black/50" @click.self="$el.close()">
            <div class="p-3">
                <input x-ref="query" x-model="query" autofocus type="search" aria-label="Nama menu" placeholder="Cari menu..." class="w-full px-4 py-3 bg-gray-50 rounded-xl" @keydown.enter.prevent="if (matches.length) location.assign(matches[0].url)">
                <div class="mt-2 max-h-[50vh] overflow-auto">
                    <template x-for="item in matches" :key="item.url">
                        <a :href="item.url" x-text="item.label" class="block px-4 py-2.5 text-sm rounded-lg hover:bg-gray-100 focus:bg-gray-100"></a>
                    </template>
                    <p x-show="!matches.length" class="p-4 text-sm text-gray-500">Menu tidak ditemukan.</p>
                </div>
                <button type="button" @click="$refs.search.close()" class="mt-2 px-4 py-2 text-sm text-primary hover:underline">Tutup</button>
            </div>
        </dialog>

        <!-- Main Content -->
        <div class="min-w-0 flex-1 flex flex-col overflow-hidden">
            <!-- Mobile Topbar -->
            <header class="bg-white dark:bg-slate-900 border-b border-gray-200 dark:border-slate-800 lg:hidden flex items-center justify-between h-16 px-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center text-white font-bold">E</div>
                    <span class="font-bold text-lg text-slate-900 dark:text-white">Eduva</span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="$store.theme.toggle()"
                        :title="$store.theme.dark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                        aria-label="Toggle dark mode"
                        class="p-2 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    >
                        <svg x-show="!$store.theme.dark" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                        <svg x-show="$store.theme.dark" x-cloak class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </button>
                    <button aria-label="Buka menu" @click="sidebarOpen = true" class="text-gray-500 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>
                </div>
            </header>

            <!-- Page Header -->
            @isset($header)
                <div class="eduva-page-header bg-white dark:bg-slate-900 border-b border-gray-200 dark:border-slate-800 py-4 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            @endisset

            <!-- Content Area -->
            <main class="min-w-0 flex-1 overflow-x-auto overflow-y-auto bg-gray-50 dark:bg-slate-950 p-4 lg:p-8 relative z-0">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
