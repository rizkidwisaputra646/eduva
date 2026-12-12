# EDUVA Guard untuk Chrome desktop

Ekstensi Manifest V3 versi 1.3.0 ini digunakan bersama aplikasi Laravel di repositori yang sama.
Versi pengembangan memakai Chrome 116 atau lebih baru dan pemasangan manual.
Gunakan HTTPS pada server sekolah. Untuk pengembangan lokal, jalankan EDUVA di
http://127.0.0.1:8000. Aktifkan ekstensi ZIP PHP dan cache Laravel persisten
yang dibagi oleh semua proses aplikasi.

## Pemasangan

1. Masuk sebagai siswa di Chrome dan buka ujian. Unduh ZIP pada layar sambungan
   atau buka /guard/download setelah login. ZIP disesuaikan dengan alamat situs.
2. Ekstrak ke folder tetap. Buka chrome://extensions dan aktifkan Mode developer.
3. Pilih Load unpacked dan pilih folder yang berisi manifest.json.
4. Muat ulang halaman ujian, buka popup EDUVA Guard, tekan tombol daya dan
   setujui izin tab. Merah berarti putus, kuning menunggu verifikasi,
   hijau berarti server sudah mengonfirmasi koneksi. Tekan lagi untuk berhenti.
5. Tunggu status terhubung, setujui aturan dan mulai dalam layar penuh.
6. Untuk pembaruan, unduh ulang dari situs yang sama, ekstrak ke folder yang
   sama dan tekan Reload di chrome://extensions. Jika alamat server berubah,
   unduh ulang dari alamat yang baru. Untuk server lokal, localhost dan
   127.0.0.1 dapat memakai ZIP yang sama selama port dan protokolnya sama.
   Tetap gunakan satu alamat selama ujian karena sesi login terpisah.

Izin scripting digunakan saat tombol daya ditekan untuk menghubungkan tab ujian yang sudah terbuka sebelum instalasi.

## Pengawasan dan batas

- Izin tabs memungkinkan Chrome menyediakan informasi tab. Guard hanya
  mengirim hostname situs HTTP(S) aktif di luar origin EDUVA selama sesi
  terhubung. Subdomain termasuk dalam hostname. Judul, path, parameter,
  fragmen, halaman internal Chrome dan riwayat sebelum ujian tidak dikirim.
- Popup dapat menghentikan pengawasan. Izin tab yang sudah diberikan tetap
  tersimpan di Chrome sampai dicabut atau ekstensi dihapus.
- Nama domain muncul sebagai GUARD_DOMAIN pada timeline dan laporan.
  Entri ini tidak menambah hitungan pelanggaran. Guru meninjau konteksnya.
- Tiga insiden yang dihitung mengunci sesi. Guru dapat membuka kembali akses.
  Tombol mulai membutuhkan koneksi langsung ke ekstensi dan bukti sekali
  pakai yang berlaku lima detik. Versi 1.0 harus diperbarui sebelum ujian.
  Ketika Chrome memutus port ekstensi, soal langsung disembunyikan dan
  akses dicabut di server. Timer tetap berjalan dan draf tetap tersimpan.
  Jika sinyal putus tidak diterima, halaman memeriksa respons port setiap
  600 ms dengan batas 2,2 detik. Jika jaringan putus, izin di server
  kedaluwarsa delapan detik setelah verifikasi terakhir.
- Aktivitas di browser lain, profil lain, perangkat lain dan mode incognito
  tidak dicakup. Jangan aktifkan ekstensi dalam mode incognito.
- Pengecekan browser, asal ekstensi dan tantangan sekali pakai membantu
  memeriksa koneksi. Ekstensi unpacked berada di bawah kendali pengguna.
  Tidak ada jaminan keaslian perangkat atau kelengkapan log. Untuk pemakaian
  institusi, gunakan perangkat terkelola dan tinjau kebijakan privasi sekolah.

## Verifikasi

Jalankan php artisan test --filter=GuardTest. Suite lama pada APP_ENV=testing
tetap dapat menguji alur tanpa ekstensi. Untuk integrasi browser gunakan
TEST_GUARD=true dan CACHE_STORE=database pada database pengujian terpisah.
Di luar testing aturan Guard selalu aktif.
