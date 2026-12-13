<x-app-layout>
    <x-slot name="header">
        <div>
            <x-breadcrumb :items="[
                ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                ['label' => 'Manajemen Akademik', 'url' => route('admin.academic.years.index')],
                ['label' => 'Kenaikan & Mutasi Siswa', 'url' => null],
            ]" />
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight mt-1">Kenaikan & Mutasi Siswa</h1>
            <p class="text-sm text-gray-500 mt-1">Tinjau usulan penempatan dari tahun ajaran asal ke tahun ajaran tujuan sebelum diproses.</p>
        </div>
    </x-slot>

    <div class="space-y-5">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.academic.promotions.index') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3 md:items-end">
                <div>
                    <label for="source_year_id" class="mb-1 block text-xs font-semibold text-gray-700">Tahun Ajaran Asal</label>
                    <select id="source_year_id" name="source_year_id" required class="w-full rounded-xl border-gray-300 text-sm">
                        <option value="">Pilih tahun asal</option>
                        @foreach($years as $year)
                            <option value="{{ $year->id }}" @selected($sourceYear?->id === $year->id)>
                                {{ $year->name }} ({{ $year->semester }}){{ $year->is_active ? ' — Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="target_year_id" class="mb-1 block text-xs font-semibold text-gray-700">Tahun Ajaran Tujuan</label>
                    <select id="target_year_id" name="target_year_id" required class="w-full rounded-xl border-gray-300 text-sm">
                        <option value="">Pilih tahun tujuan</option>
                        @foreach($targetYears as $year)
                            <option value="{{ $year->id }}" @selected($targetYear?->id === $year->id)>
                                {{ $year->name }} ({{ $year->semester }}){{ $year->is_active ? ' — Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover">
                    Tampilkan Usulan
                </button>
            </div>
        </form>

        @if($pageError)
            <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">{{ $pageError }}</div>
        @elseif($sourceYear && $targetYear)
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">
                Pemetaan otomatis mempertahankan tingkat berikutnya, jurusan/program (jika terisi), dan label rombel. Usulan tetap harus ditinjau admin.
                Kelas asal tanpa pasangan tunggal perlu dipilih manual.
            </div>

            @if($targetClasses->isEmpty())
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    Belum ada kelas aktif pada tahun tujuan. Siswa yang naik atau tinggal kelas belum dapat diproses; siswa lulus atau keluar tetap dapat ditindaklanjuti.
                </div>
            @endif

            @if($students->isEmpty())
                <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500">
                    Tidak ada siswa dengan penempatan aktif pada tahun ajaran asal yang dipilih.
                </div>
            @else
                <form id="promotion-form" method="POST" action="{{ route('admin.academic.promotions.process') }}" onsubmit="return confirm('Proses perubahan penempatan siswa yang dipilih? Data riwayat lama tetap disimpan.');">
                    @csrf
                    <input type="hidden" name="source_year_id" value="{{ $sourceYear->id }}">
                    <input type="hidden" name="target_year_id" value="{{ $targetYear->id }}">
                    <input type="hidden" name="decisions_json" id="promotion-decisions">

                    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                        <div class="flex flex-col gap-1 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="font-bold text-gray-900">Pratinjau Penempatan</h2>
                                <p class="text-xs text-gray-500">{{ $sourceYear->name }} ({{ $sourceYear->semester }}) → {{ $targetYear->name }} ({{ $targetYear->semester }})</p>
                            </div>
                            <span class="text-xs font-semibold text-gray-600">{{ $students->count() }} siswa ditemukan</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[1050px] text-left text-xs">
                                <thead class="bg-gray-50 text-[10px] uppercase tracking-wide text-gray-500">
                                    <tr>
                                        <th class="px-4 py-3">Siswa</th>
                                        <th class="px-4 py-3">Kelas Asal</th>
                                        <th class="px-4 py-3">Usulan / Tujuan</th>
                                        <th class="px-4 py-3">Tindakan</th>
                                        <th class="px-4 py-3">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($students as $row)
                                        @php
                                            $student = $row['user'];
                                            $suggested = $row['suggested_class'];
                                            $defaultAction = $row['conflict'] ? 'skip' : ($suggested ? 'promote' : 'skip');
                                        @endphp
                                        <tr class="align-top {{ $row['conflict'] ? 'bg-rose-50/40' : '' }}" data-student-id="{{ $student->id }}">
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-gray-900">{{ $student->name }}</div>
                                                <div class="mt-0.5 font-mono text-gray-500">{{ $student->identity_number ?? $student->email }}</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-gray-800">{{ $row['source_class']?->name ?? 'Kelas tidak tersedia' }}</div>
                                                <div class="mt-0.5 text-gray-500">Tingkat {{ $row['source_class']?->level ?? '-' }} · {{ $row['source_class']?->department ?: 'Tanpa jurusan' }} · {{ $row['source_class']?->section ?: 'Tanpa label' }}</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <select data-target-class class="w-full rounded-lg border-gray-300 text-xs">
                                                    <option value="">Pilih kelas tujuan</option>
                                                    @foreach($targetClasses as $class)
                                                        <option value="{{ $class->id }}" @selected($suggested?->id === $class->id)>
                                                            {{ $class->name }} ({{ $class->level ?: '?' }}){{ $class->department ? ' · ' . $class->department : '' }}{{ $class->section ? ' · ' . $class->section : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @if($row['suggestion_note'])
                                                    <p class="mt-1 text-[11px] {{ $row['conflict'] ? 'text-rose-700' : 'text-amber-700' }}">{{ $row['suggestion_note'] }}</p>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">
                                                <select data-student-action class="w-full rounded-lg border-gray-300 text-xs">
                                                    <option value="promote" @selected($defaultAction === 'promote')>Naik kelas</option>
                                                    <option value="repeat">Tinggal kelas</option>
                                                    <option value="move">Pindah kelas</option>
                                                    <option value="graduate">Lulus</option>
                                                    <option value="leave">Keluar dari rombel</option>
                                                    <option value="skip" @selected($defaultAction === 'skip')>Lewati</option>
                                                </select>
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="text" data-student-notes maxlength="255" placeholder="Wajib untuk pindah kelas" class="w-full rounded-lg border-gray-300 text-xs">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-xs text-gray-500">Siswa berstatus Lewati tidak berubah. Semua perubahan divalidasi ulang dan disimpan dalam satu transaksi.</p>
                            <button type="submit" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover">
                                Konfirmasi & Proses
                            </button>
                        </div>
                    </div>
                </form>

                <script>
                    document.getElementById('promotion-form').addEventListener('submit', function () {
                        const decisions = {};
                        this.querySelectorAll('[data-student-id]').forEach((row) => {
                            decisions[row.dataset.studentId] = {
                                action: row.querySelector('[data-student-action]').value,
                                target_class_id: row.querySelector('[data-target-class]').value || null,
                                notes: row.querySelector('[data-student-notes]').value,
                            };
                        });
                        document.getElementById('promotion-decisions').value = JSON.stringify(decisions);
                    });
                </script>
            @endif
        @endif
    </div>
</x-app-layout>
