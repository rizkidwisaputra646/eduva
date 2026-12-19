<!doctype html><html lang="id"><head><meta charset="utf-8">
<x-site-icons />
<title>Laporan pengawasan {{ $quiz->title }}</title><style>body{font:13px Arial;color:#263445;margin:30px}table{border-collapse:collapse;width:100%;margin:20px 0}td,th{border:1px solid #ccc;padding:6px;text-align:left}@media print{button{display:none}}</style></head><body>
<x-application-logo width="110" style="display:block;margin-bottom:12px" />
<button onclick="window.print()">Cetak / Simpan PDF</button><h1>Pengawasan: {{ $quiz->title }}</h1><p>{{ $quiz->course->title }} • Guru: {{ $quiz->course->teacher->name }} • Dibuat {{ now()->toIso8601String() }}</p>
<p>Guru perlu meninjau konteks kejadian. Pintasan layar tidak membuktikan tangkapan atau rekaman berhasil. Tercatat {{ $logs->count() }} kejadian dan {{ $logs->where('counted',true)->count() }} insiden yang dihitung.</p>
<h2>Ringkasan sesi</h2><table><tr><th>Siswa</th><th>Percobaan</th><th>Attempt ID</th><th>Mulai</th><th>Status</th><th>Alasan selesai</th><th>Insiden</th></tr>@foreach($sessions as $s)<tr><td>{{ $s->user->name }}</td><td>{{ $s->attempt_number }}</td><td>{{ $s->id }}</td><td>{{ $s->started_at }}</td><td>{{ $s->status }}{{ $s->access_restriction ? ' ('.$s->access_restriction.')' : '' }}</td><td>{{ $s->completion_reason }}</td><td>{{ $s->violation_count }}</td></tr>@endforeach</table>
<h2>Ringkasan untuk ditinjau</h2>
<p>Kemiripan dihitung dari irisan dibagi gabungan frasa tiga kata pada soal esai yang sama, minimal 20 kata. Ambang laporan 75%. Durasi di bawah seperempat median ditampilkan jika ada minimal lima sesi selesai. Periksa konteks sebelum mengambil keputusan.</p>
@php($bySession = $logs->groupBy('exam_session_id'))
@foreach($sessions as $session)
    @php($entries = $bySession->get($session->id, collect()))
    <h3>{{ $session->user->name }} &middot; Sesi #{{ $session->id }}</h3>
    <p>Kode sesi {{ $session->guardReference() }}</p>
    @foreach($entries->where('event_type', 'GUARD_DOMAIN')->pluck('event_metadata.app')->filter()->unique() as $webApp)
        <span>{{ $webApp }} &middot; </span>
    @endforeach
    <p>{{ $entries->where('counted', true)->count() }} insiden tercatat &middot; {{ $entries->where('event_type','GUARD_OFF')->count() }} kali Guard terputus</p>
    @foreach($findings[$session->id] ?? [] as $finding)
        <p>{{ $finding }}</p>
    @endforeach
@endforeach
<h2>Timeline dan tinjauan</h2><table><tr><th>Siswa / Waktu</th><th>Percobaan / Attempt ID</th><th>Kejadian</th><th>Insiden / Durasi</th><th>Review dan catatan</th></tr>@foreach($logs as $log)<tr><td>{{ $log->user->name }}<br>{{ $log->created_at }}</td><td>{{ $log->examSession?->attempt_number ?? '-' }}<br>{{ $log->exam_session_id ?? '-' }}</td><td>{{ $log->event_type }} {{ $log->event_metadata['domain'] ?? $log->event_metadata['clarification'] ?? '' }}<br>{{ $log->severity }}</td><td>{{ $log->counted ? 'Dihitung' : 'Raw event' }}<br>{{ $log->duration_ms !== null ? $log->duration_ms.' ms' : '-' }}</td><td>{{ $log->review_status }}@foreach($reviews->get($log->id,[]) as $review)<p>{{ $review->status }}: {{ $review->note }} ({{ $review->created_at }})</p>@endforeach</td></tr>@endforeach</table>
</body></html>
