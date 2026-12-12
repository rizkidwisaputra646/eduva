<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold">{{ $teacher ? 'Analisis Kelas AI' : 'Belajar AI' }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $teacher ? 'Tentukan topik yang perlu dibahas kembali.' : 'Pilih materi untuk merangkum dan berlatih.' }}</p>
    </x-slot>
    <div class="mx-auto max-w-5xl space-y-5">
        @if(!$course)
            <p class="eduva-card p-6">Belum ada kelas aktif.</p>
        @else
            <form method="GET" class="flex items-end flex-wrap gap-3">
                <label class="flex-1 min-w-0 text-sm font-semibold">Kelas
                    <select name="course" class="eduva-input mt-2">
                        @foreach($courses as $item)
                            <option value="{{ $item->id }}" @selected($item->is($course))>{{ $item->title }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="eduva-btn-secondary">Tampilkan</button>
            </form>
            <section class="eduva-card p-5">
                <h2 class="font-bold">{{ $teacher ? 'Nilai kelas per topik' : 'Nilai saya per topik' }}</h2>
                <p class="text-xs text-gray-500 mt-1 mb-4">Rata-rata semua pengumpulan yang dinilai, termasuk percobaan ulang. Urutan dari nilai terendah.</p>
                @forelse($scores as $row)
                    <div class="flex gap-4 items-center py-2 border-t border-gray-100 text-sm">
                        <span class="flex-1 break-words">{{ $row['topic'] }}</span>
                        <span class="text-gray-500">{{ $row['count'] }} nilai</span>
                        <strong class="tabular-nums">{{ $row['score'] }}</strong>
                    </div>
                @empty
                    <p class="text-sm">Belum ada nilai. Latihan tetap bisa dibuat dari materi.</p>
                @endforelse
            </section>
            <form method="POST" action="{{ route('study.generate') }}" class="eduva-card p-5 space-y-3">
                @csrf
                <input type="hidden" name="course" value="{{ $course->id }}">
                @if($materials->isEmpty())
                    <p>Belum ada materi yang diterbitkan.</p>
                @else
                    <label class="block text-sm font-semibold">Materi sumber
                        <select class="eduva-input mt-2" name="material" required>
                            @foreach($materials as $item)
                                <option value="{{ $item->id }}" @selected($item->is($material))>{{ $item->topic }} &middot; {{ $item->title }}</option>
                            @endforeach
                        </select>
                    </label>
                    <p class="text-xs text-gray-500">Gemini akan menerima hingga 16.000 karakter materi dan ringkasan nilai per topik. Periksa kembali hasilnya dengan materi guru.</p>
                    <button class="eduva-btn-primary" @disabled(isset($result['pending']))>Buat panduan belajar</button>
                @endif
            </form>
            @if(isset($result['pending']))
                <p role="status" x-data x-init="setTimeout(() => location.reload(), 5000)">Menyiapkan panduan belajar&hellip;</p>
            @elseif(isset($result['error']))
                <p role="alert" class="text-red-700">{{ $result['error'] }} Tunggu 30 detik sebelum mencoba lagi.</p>
            @elseif($result)
                <article class="eduva-card p-6 space-y-4 break-words">
                    <h2 class="text-lg font-bold">Ringkasan &middot; {{ $material->title }}</h2>
                    <p class="whitespace-pre-line text-sm leading-relaxed">{{ $result['summary'] }}</p>
                    <h3 class="font-bold">{{ $teacher ? 'Saran mengajar' : 'Fokus belajar' }}</h3>
                    <p class="whitespace-pre-line text-sm leading-relaxed">{{ $result['insight'] }}</p>
                    @foreach(['cards' => 'Kartu belajar', 'practice' => 'Latihan remedial'] as $field => $heading)
                        <h3 class="font-bold">{{ $heading }}</h3>
                        @foreach($result[$field] as $card)
                            <details class="bg-gray-50 rounded-xl p-4 text-sm">
                                <summary class="cursor-pointer font-medium">{{ $card['question'] }}</summary>
                                <p class="mt-3 whitespace-pre-line">{{ $card['answer'] }}</p>
                            </details>
                        @endforeach
                    @endforeach
                </article>
            @endif
        @endif
    </div>
</x-app-layout>
