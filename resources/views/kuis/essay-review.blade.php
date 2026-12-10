<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-bold">Tinjauan kemiripan esai</h1></x-slot>
    <div class="max-w-4xl mx-auto space-y-4">
        <a href="{{ route('quizzes.show', $quiz) }}" class="text-primary">← {{ $quiz->title }}</a>
        <p>Pasangan diurutkan berdasarkan kesamaan kata pada soal yang sama. Guru dapat meminta AI membandingkan isi dua jawaban. Nilai tetap ditentukan guru.</p>
        @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
        @if($review)
            <section class="eduva-card p-4 space-y-2">
                <h2 class="font-bold">Hasil perbandingan AI</h2>
                @foreach(['a','b'] as $key)
                    <blockquote><strong>{{ $review[$key]['name'] }}</strong> — {{ $review['detail']['kutipan_'.$key] }}</blockquote>
                @endforeach
                <p>{{ $review['detail']['alasan'] }}</p>
            </section>
        @endif
        @forelse(array_slice($pairs, 0, 50) as $pair)
            <form class="eduva-card p-4 space-y-3" method="POST" action="{{ route('essays.compare', $quiz) }}">
                @csrf
                <h2 class="font-bold">Soal #{{ $pair['question'] }}</h2>
                <input type="hidden" name="question" value="{{ $pair['question'] }}">
                @foreach(['a','b'] as $key)
                    @php($answer = $essays[$pair['question']][$pair[$key]])
                    <input type="hidden" name="{{ $key }}" value="{{ $pair[$key] }}">
                    <details><summary>{{ $answer['name'] }} · Percobaan {{ $answer['attempt'] }}</summary><p class="break-words">{{ $answer['text'] }}</p></details>
                @endforeach
                <button class="eduva-btn-secondary">Bandingkan kedua jawaban dengan AI</button>
            </form>
        @empty
            <p>Belum ada pasangan jawaban dengan sedikitnya tiga kata yang sama.</p>
        @endforelse
    </div>
</x-app-layout>
