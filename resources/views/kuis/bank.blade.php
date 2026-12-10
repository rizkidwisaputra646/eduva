<x-app-layout>
    <x-slot name="header"><h1 class="font-bold text-xl">Bank Soal · {{ $quiz->course->title }}</h1></x-slot>
    <div class="max-w-4xl mx-auto space-y-4">
        <a class="text-primary" href="{{ route('quizzes.show', $quiz) }}">← Kelola {{ $quiz->title }}</a>
        @if(session('success')) <p role="status">{{ session('success') }}</p> @endif
        @if($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        <form method="POST" action="{{ route('bank.configure', $quiz) }}" class="eduva-card p-4 space-y-3">
            @csrf
            <label class="block font-semibold">Jumlah soal per percobaan
                <input class="eduva-input" type="number" min="1" max="{{ $quiz->questions->count() }}" name="packet_size" value="{{ $quiz->packet_size }}" placeholder="Semua soal kuis">
            </label>
            <p class="text-sm">Tersedia {{ $quiz->questions->count() }} soal di kuis ini. Setiap percobaan baru mendapat pilihan acak dari soal kuis.</p>
            <label class="block"><input name="forward_only" type="checkbox" value="1" @checked($quiz->forward_only)> Kerjakan berurutan tanpa kembali ke soal sebelumnya</label>
            <button class="eduva-btn-primary">Simpan pengaturan paket</button>
        </form>
        <details class="eduva-card p-4">
            <summary class="font-semibold cursor-pointer">Simpan soal dari kuis ini ke bank kelas</summary>
            <form method="POST" action="{{ route('bank.save', $quiz) }}" class="mt-3 space-y-3">
                @csrf
                <label class="block">Topik<input required maxlength="255" name="topic" class="eduva-input" value="{{ $quiz->topic }}"></label>
                <label class="block">Kesulitan<select class="eduva-input" name="difficulty">@foreach(['mudah','sedang','sulit'] as $level)<option>{{ $level }}</option>@endforeach</select></label>
                @foreach($quiz->questions as $q)
                    <label class="block"><input type="checkbox" name="ids[]" value="{{ $q->id }}"> #{{ $q->id }} {{ Str::limit(strip_tags($q->question_text), 140) }}</label>
                @endforeach
                <button class="eduva-btn-primary">Simpan pilihan ke bank</button>
            </form>
        </details>
        <section class="eduva-card p-4 space-y-3">
            <h2 class="font-semibold">Ambil soal dari bank kelas</h2>
            <form method="GET" class="flex flex-wrap items-end gap-2">
                <label>Topik<input class="eduva-input" name="topic" value="{{ request('topic') }}"></label>
                <label>Kesulitan<select class="eduva-input" name="difficulty"><option value="">Semua</option>@foreach(['mudah','sedang','sulit'] as $level)<option @selected(request('difficulty') === $level)>{{ $level }}</option>@endforeach</select></label>
                <button class="eduva-btn-secondary">Filter</button>
            </form>
            <form method="POST" action="{{ route('bank.import', $quiz) }}" class="space-y-3">
                @csrf
                @forelse($entries as $entry)
                    <label class="block"><input type="checkbox" name="ids[]" value="{{ $entry->id }}"> {{ $entry->topic }} · {{ $entry->difficulty }} · #{{ $entry->id }} {{ Str::limit(strip_tags($entry->content['question_text']), 140) }}</label>
                @empty
                    <p>Belum ada soal yang sesuai.</p>
                @endforelse
                @if($entries->count())<button class="eduva-btn-primary">Salin pilihan ke kuis</button>@endif
            </form>
            {{ $entries->links() }}
        </section>
    </div>
</x-app-layout>
