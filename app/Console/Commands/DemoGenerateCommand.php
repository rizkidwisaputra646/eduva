<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DemoDataTracker;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoGenerateCommand extends Command
{
    protected $signature = 'demo:generate';

    protected $description = 'Generate a complete, traceable EDUVA demo dataset';

    public function handle(DemoDataTracker $tracker): int
    {
        if ($this->laravel->environment('production')) {
            $this->error('Perintah demo dinonaktifkan pada environment production.');

            return self::FAILURE;
        }

        if (! Schema::hasTable(DemoDataTracker::REGISTRY_TABLE)) {
            $this->error('Tabel pelacakan demo belum tersedia. Jalankan php artisan migrate pada database non-production.');

            return self::FAILURE;
        }

        DB::transaction(fn () => app(DemoDataSeeder::class)->run());

        $this->info('Data demonstrasi EDUVA siap digunakan.');
        $this->table(
            ['Jenis data', 'Jumlah'],
            $tracker->countByTable()
                ->map(fn ($total, $table) => [$this->label($table), $total])
                ->values()
                ->all()
        );

        $accounts = [];
        foreach (DemoDataSeeder::accountDefinitions() as $definition) {
            $record = DB::table(DemoDataTracker::REGISTRY_TABLE)
                ->where('record_key', $definition['key'])
                ->first();

            if ($record) {
                $user = User::find($record->record_id);
                if ($user) {
                    $accounts[] = [
                        $definition['role'],
                        $user->name,
                        $user->identity_number,
                        $user->email,
                        DemoDataSeeder::PASSWORD,
                    ];
                }
            }
        }

        $this->newLine();
        $this->info('Kredensial akun demo (password sama untuk semua akun):');
        $this->table(['Role', 'Nama', 'NIS/NIP untuk login', 'Email', 'Password'], $accounts);

        return self::SUCCESS;
    }

    private function label(string $table): string
    {
        return [
            'academic_years' => 'Tahun ajaran',
            'users' => 'Akun guru/siswa',
            'school_classes' => 'Kelas',
            'student_class_histories' => 'Penempatan siswa',
            'teacher_class_assignments' => 'Penugasan guru',
            'courses' => 'Mata pelajaran',
            'course_user' => 'Keanggotaan mata pelajaran',
            'materials' => 'Materi',
            'announcements' => 'Pengumuman kelas',
            'attendances' => 'Aktivitas presensi',
            'attendance_logs' => 'Data kehadiran',
            'quizzes' => 'Kuis dan ulangan',
            'questions' => 'Soal',
            'options' => 'Pilihan jawaban',
            'exam_sessions' => 'Sesi pengerjaan',
            'submissions' => 'Nilai/pengumpulan',
        ][$table] ?? $table;
    }
}
