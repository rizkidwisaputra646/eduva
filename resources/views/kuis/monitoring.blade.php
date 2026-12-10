<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    'Kelas & Mata Pelajaran' => route('kelas.index'),
                    ($quiz->course->title ?? 'Kelas') => route('kelas.show', $quiz->course_id),
                    ('Kelola Soal') => route('quizzes.show', $quiz->id),
                    'Monitoring Ujian' => ''
                ]" />
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight mt-1">Monitoring Ujian: {{ $quiz->title }}</h1>
                <p class="text-sm text-slate-500 mt-0.5">{{ $quiz->course->title }} &bull; Pengampu: {{ $quiz->course->teacher->name ?? '-' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('quizzes.show', $quiz->id) }}" class="eduva-btn-secondary text-xs py-2 px-3.5">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali ke Soal</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-6" data-sse="{{ config('exam.sse_enabled') ? '1' : '0' }}" x-data="examDashboard">
        <!-- Toolbar Ekspor & Status Pembaruan -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-slate-600 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Pembaruan otomatis setiap 5 detik. Insiden adalah sinyal untuk ditinjau guru. Pembaruan terakhir: <strong class="text-slate-900" x-text="updated || 'menunggu'"></strong></span>
            </div>
            <div class="flex items-center gap-2">
                <a class="eduva-btn-secondary text-xs py-1.5 px-3" :href="exportUrl('csv')">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-slate-500"></i>
                    <span>CSV</span>
                </a>
                <a class="eduva-btn-secondary text-xs py-1.5 px-3" :href="exportUrl('xlsx')">
                    <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Excel</span>
                </a>
                <a class="eduva-btn-secondary text-xs py-1.5 px-3" target="_blank" :href="exportUrl('print')">
                    <i data-lucide="printer" class="w-3.5 h-3.5 text-primary"></i>
                    <span>Cetak / PDF</span>
                </a>
            </div>
        </div>

        <div x-show="error" x-cloak role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
            <span x-text="error"></span>
        </div>

        <!-- Ringkasan Monitoring -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
            <template x-for="[key,label] in Object.entries({enrolled:'Total Peserta',active:'Sedang Mengerjakan',not_started:'Belum Mulai',submitted:'Sudah Mengumpulkan',online:'Online',offline:'Offline',focus_lost:'Kehilangan Fokus',critical:'Mencapai Batas',incidents:'Total Insiden',auto_submitted:'Dikumpulkan Otomatis'})">
                <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500" x-text="label"></p>
                    <strong class="text-2xl font-bold text-slate-900 mt-1 block" x-text="metrics[key] ?? 0"></strong>
                </div>
            </template>
        </div>

        <!-- Kebijakan Pengawasan -->
        <details class="bg-white p-5 border border-slate-200/80 rounded-2xl shadow-xs">
            <summary class="font-bold text-sm text-slate-900 cursor-pointer flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex min-w-0 items-center gap-2">
                    <i data-lucide="sliders-horizontal" class="w-4 h-4 text-primary"></i>
                    <span class="break-words">Konfigurasi Kebijakan Pengawasan (Untuk Sesi Baru)</span>
                </span>
                <span class="text-xs font-medium text-primary">Ubah Pengaturan</span>
            </summary>
            @php($policy = \App\Services\ExamMonitoringService::policy($quiz))
            <form method="POST" action="{{ url('/guru/ujian/'.$quiz->id.'/monitoring/settings') }}" class="grid md:grid-cols-3 gap-4 mt-5 pt-4 border-t border-slate-100" x-data="{preset:'{{ $policy['preset'] }}'}">
                @csrf
                <label class="text-xs font-semibold text-slate-700">
                    Preset
                    <select class="eduva-input mt-1 py-2 text-xs" name="preset" x-model="preset" @change="if(preset!=='custom'){for(const el of $el.form.querySelectorAll('select[data-policy]')){const key=el.name;el.value=(['enabled','interactions','block_concurrent','tab_switch','window_focus','monitor_copy','monitor_paste','monitor_cut','monitor_contextmenu','monitor_shortcuts','warnings','heartbeat','live_monitoring'].includes(key)||(preset==='strict'&&key==='fullscreen'))?'1':'0';}}">
                        <option value="standard">Standard</option>
                        <option value="strict">Strict</option>
                        <option value="custom">Custom</option>
                    </select>
                </label>

                @foreach(['enabled'=>'Aktifkan monitoring','tab_switch'=>'Pantau perpindahan tab','window_focus'=>'Pantau fokus jendela','fullscreen'=>'Wajib fullscreen','interactions'=>'Pantau interaksi halaman','monitor_copy'=>'Catat copy','monitor_paste'=>'Catat paste','monitor_cut'=>'Catat cut','monitor_contextmenu'=>'Catat menu konteks','monitor_shortcuts'=>'Catat shortcut tertentu','restrict_copy'=>'Batasi copy','restrict_paste'=>'Batasi paste','restrict_cut'=>'Batasi cut','restrict_contextmenu'=>'Batasi menu konteks','restrict_clipboard'=>'Batasi seluruh clipboard/menu','heartbeat'=>'Pantau status koneksi (autosave tetap aktif)','live_monitoring'=>'Tampilkan monitoring selama ujian','warnings'=>'Peringatan siswa','block_concurrent'=>'Satu jendela aktif','allow_resume_after_threshold'=>'Izinkan lanjut setelah tindakan Tutup Ujian','require_seb'=>'Wajib Config Key SEB sekolah'] as $key=>$label)
                <label class="text-xs font-semibold text-slate-700">
                    {{ $label }}
                    <select data-policy name="{{ $key }}" class="eduva-input mt-1 py-2 text-xs" @change="preset='custom'">
                        <option value="0" @selected(!$policy[$key])>Tidak</option>
                        <option value="1" @selected($policy[$key])>Ya</option>
                    </select>
                </label>
                @endforeach

                <label class="text-xs font-semibold text-slate-700">
                    Ambang Insiden (Batas Perpindahan)
                    <input class="eduva-input mt-1 py-2 text-xs" type="number" name="threshold" min="1" max="100" value="{{ $policy['threshold'] }}">
                </label>

                <label class="text-xs font-semibold text-slate-700">
                    Tindakan Saat Batas Tercapai
                    <select class="eduva-input mt-1 py-2 text-xs" name="threshold_action">
                        <option value="warning" @selected(($policy['threshold_action'] ?? 'warning')==='warning')>Peringatan — siswa tetap melanjutkan</option>
                        <option value="lock_exam" @selected(($policy['threshold_action'] ?? '')==='lock_exam')>Kunci ujian — guru membuka akses</option>
                        <option value="auto_submit" @selected(($policy['threshold_action'] ?? '')==='auto_submit')>Kumpulkan otomatis</option>
                        <option value="close_exam" @selected(($policy['threshold_action'] ?? '')==='close_exam')>Tutup ujian — hentikan akses</option>
                    </select>
                </label>

                <label class="text-xs font-semibold text-slate-700">
                    Fullscreen Tidak Didukung
                    <select class="eduva-input mt-1 py-2 text-xs" name="fullscreen_fallback">
                        <option value="allow" @selected($policy['fullscreen_fallback']==='allow')>Izinkan dengan pemberitahuan</option>
                        <option value="block" @selected($policy['fullscreen_fallback']==='block')>Minta perangkat lain / akomodasi guru</option>
                    </select>
                </label>

                <p class="text-xs text-slate-500 md:col-span-3">Peringatan membolehkan siswa melanjutkan; Kunci Ujian menunggu guru membuka akses; Tutup Ujian mengikuti izin melanjutkan di atas. Kebijakan baru berlaku untuk sesi baru.</p>
                <div class="md:col-span-3">
                    <button class="eduva-btn-primary text-xs py-2 px-5">Simpan Kebijakan</button>
                </div>
            </form>
        </details>

        <!-- Filter & Pencarian -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input class="eduva-input py-2 text-xs" placeholder="Cari nama atau NIM..." x-model="search">
            <select class="eduva-input py-2 text-xs" x-model="classFilter">
                <option value="">Semua kelas</option>
                <template x-for="name in [...new Set(rows.map(r=>r.class))]" :key="name">
                    <option :value="name" x-text="name"></option>
                </template>
            </select>
            <select class="eduva-input py-2 text-xs" x-model="statusFilter">
                <option value="">Semua status</option>
                <option value="not_started">Belum mulai</option>
                <option value="in_progress">Sedang ujian</option>
                <option value="submitted">Dikumpulkan</option>
                <option value="time_out">Waktu habis</option>
                <option value="locked">Dikunci oleh kebijakan</option>
                <option value="closed">Akses dihentikan</option>
            </select>
            <select class="eduva-input py-2 text-xs" x-model="riskFilter">
                <option value="">Semua risiko</option>
                <option value="normal">Aktivitas normal</option>
                <option value="warning">Mendapat peringatan</option>
                <option value="critical">Mencapai batas</option>
            </select>
            <select class="eduva-input py-2 text-xs" x-model="sort">
                <option value="name">Urutkan: Nama</option>
                <option value="count">Urutkan: Insiden terbanyak</option>
                <option value="activity">Urutkan: Aktivitas terbaru</option>
            </select>
        </div>

        <!-- Tabel Monitoring Siswa -->
        <div class="overflow-x-auto bg-white border border-slate-200/80 rounded-2xl shadow-xs">
            <div class="md:hidden divide-y divide-slate-100">
                <template x-for="row in filtered" :key="row.id">
                    <article class="p-4 space-y-3 text-xs">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <strong class="block break-words text-sm text-slate-900" x-text="row.name"></strong>
                                <span class="text-slate-500 font-mono" x-text="row.identity"></span>
                                <span class="text-slate-500 block" x-show="row.attempt_number" x-text="'Percobaan #' + row.attempt_number"></span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full font-semibold" :class="row.status === 'submitted' ? 'bg-emerald-50 text-emerald-700' : (row.status === 'in_progress' ? 'bg-primary-50 text-primary-700' : 'bg-slate-100 text-slate-600')" x-text="row.status"></span>
                        </div>
                        <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-slate-600">
                            <div><dt class="text-slate-400">Kelas</dt><dd class="break-words" x-text="row.class"></dd></div>
                            <div><dt class="text-slate-400">Koneksi / Fokus</dt><dd x-text="row.connection + ' / ' + (row.focus || 'unknown')"></dd></div>
                            <div><dt class="text-slate-400">Aktivitas terakhir</dt><dd x-text="row.last_activity ? new Date(row.last_activity).toLocaleTimeString() : '-'"></dd></div>
                            <div><dt class="text-slate-400">Insiden / Risiko</dt><dd><strong x-text="row.count"></strong> / {{ $policy['threshold'] }} <span class="capitalize" x-text="row.risk"></span></dd></div>
                        </dl>
                        <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-3 font-semibold">
                            <button type="button" class="text-primary" @click="student=String(row.id);refresh(true)">Detail</button>
                            <button type="button" class="text-emerald-700" x-show="row.access_restriction && row.session_id" @click="actionRow=row;actionType='release';note=''">Buka Akses</button>
                            <button type="button" class="text-rose-600" x-show="row.status==='in_progress'" @click="actionRow=row;actionType='end';note=''">Akhiri</button>
                            <button type="button" class="text-slate-600" x-show="row.status==='in_progress'" @click="actionRow=row;actionType='accommodation';note=''">Akomodasi</button>
                        </div>
                    </article>
                </template>
            </div>
            <table class="hidden md:table min-w-[900px] w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="p-3.5">Siswa / NIM</th>
                        <th class="p-3.5">Kelas</th>
                        <th class="p-3.5">Status Ujian</th>
                        <th class="p-3.5">Koneksi / Fokus</th>
                        <th class="p-3.5">Aktivitas Terakhir</th>
                        <th class="p-3.5">Perpindahan / Risiko</th>
                        <th class="p-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="row in filtered" :key="row.id">
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="p-3.5">
                                <strong class="text-slate-900 block" x-text="row.name"></strong>
                                <span class="text-slate-500 font-mono" x-text="row.identity"></span>
                                <span class="text-slate-500 block" x-show="row.attempt_number" x-text="'Percobaan #' + row.attempt_number"></span>
                            </td>
                            <td class="p-3.5 text-slate-700" x-text="row.class"></td>
                            <td class="p-3.5">
                                <span class="px-2.5 py-0.5 rounded-full font-semibold"
                                    :class="row.status === 'submitted' ? 'bg-emerald-50 text-emerald-700' : (row.status === 'in_progress' ? 'bg-primary-50 text-primary-700' : 'bg-slate-100 text-slate-600')"
                                    x-text="row.status"></span>
                            </td>
                            <td class="p-3.5">
                                <span class="font-semibold text-slate-800" x-text="row.connection"></span>
                                <p class="text-slate-500" x-text="row.focus || 'unknown'"></p>
                            </td>
                            <td class="p-3.5 text-slate-600" x-text="row.last_activity ? new Date(row.last_activity).toLocaleTimeString() : '-'"></td>
                            <td class="p-3.5">
                                <strong class="text-sm" x-text="row.count"></strong>
                                <span class="text-slate-400"> / {{ $policy['threshold'] }}</span>
                                <p class="font-semibold capitalize" :class="row.risk==='critical' ? 'text-rose-600' : (row.risk==='warning' ? 'text-amber-600' : 'text-emerald-600')" x-text="row.risk"></p>
                            </td>
                            <td class="p-3.5 text-right space-x-2">
                                <button type="button" class="text-primary hover:underline font-semibold" @click="student=String(row.id);refresh(true)">Detail</button>
                                <button type="button" class="text-emerald-700 hover:underline font-semibold" x-show="row.access_restriction && row.session_id" @click="actionRow=row;actionType='release';note=''">Buka Akses</button>
                                <button type="button" class="text-rose-600 hover:underline font-semibold" x-show="row.status==='in_progress'" @click="actionRow=row;actionType='end';note=''">Akhiri</button>
                                <button type="button" class="text-slate-600 hover:underline font-semibold" x-show="row.status==='in_progress'" @click="actionRow=row;actionType='accommodation';note=''">Akomodasi</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <p class="p-6 text-center text-xs text-slate-500" x-show="filtered.length===0">Tidak ada peserta sesuai filter.</p>
        </div>

        <!-- Incident Timeline -->
        <section class="bg-white border border-slate-200/80 rounded-2xl shadow-xs p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <h2 class="font-bold text-base text-slate-900">Incident Timeline Aktivitas Siswa</h2>
                <button type="button" class="text-xs font-semibold text-primary hover:underline" @click="student='';refresh(true)">Tampilkan Semua Siswa</button>
            </div>

            <template x-if="selectedStudent">
                <div class="bg-primary-50/70 border border-primary-100 rounded-xl p-4 text-xs text-slate-700 space-y-1">
                    <strong class="text-sm text-slate-900 block" x-text="selectedStudent.name"></strong>
                    <p>Mulai: <span x-text="selectedStudent.started_at ? new Date(selectedStudent.started_at).toLocaleString() : '-'"></span> &bull; Sisa Waktu: <span x-text="selectedStudent.remaining_seconds < 0 ? 'tanpa batas' : selectedStudent.remaining_seconds + ' detik'"></span></p>
                    <p>Fokus Hilang: <strong x-text="selectedStudent.focus_count"></strong> &bull; Fullscreen: <strong x-text="selectedStudent.fullscreen_count"></strong> &bull; Shortcut: <strong x-text="selectedStudent.shortcut_count"></strong> &bull; Clipboard: <strong x-text="selectedStudent.clipboard_count"></strong> &bull; Interupsi Koneksi: <strong x-text="selectedStudent.offline_count"></strong></p>
                </div>
            </template>

            <div class="divide-y divide-slate-100">
                <template x-for="event in events" :key="event.id">
                    <article class="py-3 flex justify-between gap-3 text-xs">
                        <div class="min-w-0 break-words">
                            <div class="flex flex-wrap items-center gap-2">
                                <strong class="text-slate-900" x-text="event.user.name"></strong>
                                <span class="text-slate-400">&bull;</span>
                                <time class="text-slate-500 font-mono" x-text="new Date(event.created_at).toLocaleString()"></time>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500" x-show="event.exam_session" x-text="'Percobaan #' + event.exam_session.attempt_number + ' · Sesi #' + event.exam_session_id"></p>
                            <p class="mt-1 text-slate-700">
                                <span class="font-semibold" x-text="event.event_type"></span> &bull;
                                <span x-text="event.counted ? 'Insiden dihitung' : 'Raw event / informasi'"></span> &bull;
                                <span class="capitalize" x-text="event.severity"></span>
                            </p>
                            <p class="text-slate-500 mt-0.5" x-show="event.duration_ms!==null">Durasi tidak aktif: <strong x-text="(event.duration_ms/1000).toFixed(1)"></strong> detik</p>
                            <template x-for="review in reviews.filter(r=>r.exam_log_id===event.id)" :key="review.id">
                                <p class="text-xs text-slate-600 mt-1 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200"><strong x-text="review.teacher_name"></strong>: <span x-text="review.note"></span> (<span x-text="review.status"></span>)</p>
                            </template>
                        </div>
                        <button type="button" class="text-primary hover:underline font-semibold self-start shrink-0" @click="selectedEvent=event;note=''">Tinjau</button>
                    </article>
                </template>
            </div>

            <button type="button" class="eduva-btn-secondary text-xs py-1.5 px-3" x-show="more" :disabled="loading" @click="refresh(false,true)">Muat kejadian lebih lama</button>
            <p class="text-xs text-slate-500 text-center py-4" x-show="events.length===0">Belum ada kejadian tercatat.</p>
        </section>

        <!-- Modal Review / Akhiri / Akomodasi -->
        <div x-show="selectedEvent||actionRow" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <form @submit.prevent="selectedEvent?saveReview():confirmAction()" class="bg-white rounded-2xl border border-slate-200 shadow-2xl p-6 max-w-lg w-full space-y-4">
                <h2 class="font-bold text-lg text-slate-900" x-text="selectedEvent?'Review Kejadian':actionType==='end'?'Konfirmasi Akhiri Ujian':actionType==='release'?'Buka Kembali Akses Ujian':'Akomodasi Siswa'"></h2>
                <p class="text-xs text-slate-600" x-show="actionRow" x-text="actionType==='end'?'Jawaban yang tersimpan akan dikumpulkan. Tindakan dicatat di audit.':actionType==='release'?'Hapus pembatasan dan izinkan siswa melanjutkan sesi ini. Tindakan dicatat di audit.':'Monitoring dan pembatasan browser dinonaktifkan untuk siswa ini. Muat ulang halaman siswa setelah menyimpan.'"></p>
                <select x-show="selectedEvent" class="eduva-input py-2 text-xs" x-model="reviewStatus">
                    <option value="reviewed">Ditinjau</option>
                    <option value="dismissed">False positive / abaikan</option>
                    <option value="warning">Beri peringatan</option>
                </select>
                <label class="block text-xs font-semibold text-slate-700">
                    Alasan / catatan (wajib)
                    <textarea class="eduva-input mt-1.5 text-xs" rows="3" x-model="note" required maxlength="3000"></textarea>
                </label>
                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" class="eduva-btn-secondary text-xs py-2" @click="selectedEvent=null;actionRow=null;note=''">Batal</button>
                    <button class="eduva-btn-primary text-xs py-2">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
