<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-7">
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Masuk ke Portal EDUVA</h2>
        <p class="text-sm text-slate-500 mt-1.5">Gunakan NIM (Siswa), NIP (Guru), atau ID Administrator Anda.</p>
    </div>

    @if ($errors->any())
        <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-start gap-2.5">
            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold">Gagal masuk ke akun</p>
                <p class="mt-0.5">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="{ showPassword: false, submitting: false }" @submit="submitting = true">
        @csrf

        <!-- NIM / NIP / ID Pengguna -->
        <div>
            <label for="identity_number" class="block text-xs font-semibold text-slate-700 mb-1.5">NIM / NIP / ID Pengguna</label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i data-lucide="user" class="w-4 h-4"></i>
                </span>
                <input
                    id="identity_number"
                    class="eduva-input pl-10"
                    type="text"
                    name="identity_number"
                    value="{{ old('identity_number') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="Contoh: 202401001 atau 19850101..."
                />
            </div>
            <x-input-error :messages="$errors->get('identity_number')" class="mt-1.5 text-xs text-rose-600" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex justify-between items-center mb-1.5">
                <label for="password" class="block text-xs font-semibold text-slate-700">Password</label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-semibold text-primary hover:text-primary-hover transition-colors" href="{{ route('password.request') }}">
                        Lupa password?
                    </a>
                @endif
            </div>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                </span>
                <input
                    id="password"
                    class="eduva-input pl-10 pr-10"
                    :type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan password Anda"
                />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1 rounded-lg transition-colors"
                    aria-label="Tampilkan atau sembunyikan password"
                >
                    <i data-lucide="eye" class="w-4 h-4" x-show="!showPassword"></i>
                    <i data-lucide="eye-off" class="w-4 h-4" x-show="showPassword" x-cloak></i>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-rose-600" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center">
            <input id="remember_me" type="checkbox" class="w-4 h-4 text-primary bg-white border-slate-300 rounded focus:ring-primary/30" name="remember">
            <label for="remember_me" class="ml-2 text-xs font-medium text-slate-600">Ingat saya di perangkat ini</label>
        </div>

        <div class="pt-1">
            <button
                type="submit"
                :disabled="submitting"
                class="eduva-btn-primary w-full py-3"
            >
                <template x-if="!submitting">
                    <span class="inline-flex items-center gap-2">
                        <span>Masuk</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </span>
                </template>
                <template x-if="submitting">
                    <span class="inline-flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Memproses...</span>
                    </span>
                </template>
            </button>
        </div>

        <div class="pt-2">
            <p class="text-[11px] text-slate-500 bg-slate-50 py-2.5 px-3.5 rounded-xl border border-slate-100 text-center">
                Pendaftaran akun siswa &amp; guru dikelola oleh <strong>Administrator Sekolah</strong>.
            </p>
        </div>
    </form>
</x-guest-layout>
