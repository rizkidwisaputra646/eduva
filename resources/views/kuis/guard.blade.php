<x-app-layout>
    <section class="eduva-card mx-auto max-w-2xl p-6 sm:p-9 space-y-5" data-guard="setup">
        <p class="text-sm font-semibold text-primary">EDUVA Guard &middot; Google Chrome desktop</p>
        <h1 class="text-2xl font-bold">Hubungkan Guard untuk {{ $quiz->title }}</h1>
        <p class="text-sm leading-relaxed">Selama ujian, guru dapat melihat waktu perpindahan fokus dan nama domain web yang aktif di Chrome. Guard tidak mengirim alamat lengkap, isi halaman, atau riwayat sebelumnya. Log domain perlu ditinjau guru. Pengawasan berakhir setelah sesi selesai atau tab ujian ditutup.</p>
        <a class="eduva-btn-primary" href="{{ route('guard.download') }}">Unduh EDUVA Guard 1.3.0 (.zip)</a>
        <ol class="list-decimal pl-5 text-sm space-y-3">
            <li>Ekstrak ZIP. Jika sudah terpasang, ganti isi folder lama lalu tekan ikon muat ulang pada kartu EDUVA Guard di chrome://extensions. Pastikan popup menampilkan v1.3.0. Di Chrome, buka <code>chrome://extensions</code> dan aktifkan Mode developer.</li>
            <li>Pilih <strong>Muat yang belum dipaketkan</strong> (Load unpacked), lalu pilih folder berisi manifest.json.</li>
            <li>Muat ulang halaman ini. Buka ikon ekstensi EDUVA Guard, pilih <strong>tombol daya Hubungkan</strong>, lalu izinkan akses tab.</li>
        </ol>
        <p class="p-4 bg-amber-50 text-amber-800 rounded-xl text-sm">Jika Guard terputus, pengerjaan dijeda. Timer sesi yang sudah dimulai tetap berjalan. Sambungkan lagi dari tab ini.</p>
        <p role="status" class="text-sm text-gray-500">Menunggu Guard. Halaman ini akan terbuka otomatis setelah terhubung.</p>
        <a class="text-sm text-primary underline" href="{{ route('kelas.show', $quiz->course_id) }}">Kembali ke kelas</a>
    </section>
</x-app-layout>
