<x-app-layout>
    <section class="eduva-card mx-auto max-w-2xl p-6 sm:p-9 space-y-5" data-guard="setup">
        <p class="flex items-center gap-2 text-sm font-semibold text-primary">
            <x-application-logo mark class="w-6 h-6 shrink-0" aria-hidden="true" />
            EDUVA Guard &middot; Google Chrome desktop
        </p>
        <h1 class="text-2xl font-bold">Hubungkan Guard untuk {{ $quiz->title }}</h1>
        <p class="text-sm leading-relaxed">Saat ujian, guru melihat perubahan fokus, domain aktif, dan indikasi pintasan layar atau cetak yang diterima Chrome. Guard menambahkan kode sesi pada layar dan menutupi soal saat fokus berpindah. Guard tidak merekam layar, isi ketikan, URL lengkap, atau nama aplikasi desktop. Pengawasan berakhir saat sesi selesai atau tab ujian ditutup.</p>
        <a class="eduva-btn-primary" href="{{ route('guard.download') }}">Unduh EDUVA Guard 1.4.1 (.zip)</a>
        <ol class="list-decimal pl-5 text-sm space-y-3">
            <li>Ekstrak ZIP, buka <code>chrome://extensions</code> dan aktifkan Mode developer. Untuk memperbarui, ganti isi folder lama dan klik ikon muat ulang ekstensi. Pastikan popup menampilkan v1.4.1.</li>
            <li>Pilih <strong>Muat yang belum dipaketkan</strong> (Load unpacked), lalu pilih folder berisi manifest.json.</li>
            <li>Muat ulang halaman ini. Buka ikon ekstensi EDUVA Guard, pilih <strong>tombol daya Hubungkan</strong>, lalu izinkan akses tab.</li>
        </ol>
        <p class="p-4 bg-amber-50 text-amber-800 rounded-xl text-sm">Jika Guard terputus, pengerjaan dijeda. Timer sesi yang sudah dimulai tetap berjalan. Sambungkan lagi dari tab ini.</p>
        <p role="status" class="text-sm text-gray-500">Menunggu Guard. Halaman ini akan terbuka otomatis setelah terhubung.</p>
        <a class="text-sm text-primary underline" href="{{ route('kelas.show', $quiz->course_id) }}">Kembali ke kelas</a>
    </section>
</x-app-layout>
