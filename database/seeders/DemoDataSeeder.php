<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\ExamSession;
use App\Models\Material;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\Submission;
use App\Models\TeacherClassAssignment;
use App\Models\User;
use App\Services\DemoDataTracker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DemoDataSeeder extends Seeder
{
    public const PASSWORD = 'EduvaDemo!2026';

    private DemoDataTracker $tracker;

    public static function accountDefinitions(): array
    {
        return [
            ['key' => 'demo:v1:user:teacher:01', 'role' => 'Guru', 'name' => 'Dewi Anggraini', 'identity_number' => '198705152026011001', 'email' => 'guru.demo.01@eduva.local'],
            ['key' => 'demo:v1:user:teacher:02', 'role' => 'Guru', 'name' => 'Rudi Hartono', 'identity_number' => '199002152026011002', 'email' => 'guru.demo.02@eduva.local'],
            ['key' => 'demo:v1:user:student:01', 'role' => 'Siswa', 'name' => 'Alya Putri Ramadhani', 'identity_number' => '2026000001', 'email' => 'siswa.demo.01@eduva.local'],
            ['key' => 'demo:v1:user:student:02', 'role' => 'Siswa', 'name' => 'Bima Saputra', 'identity_number' => '2026000002', 'email' => 'siswa.demo.02@eduva.local'],
            ['key' => 'demo:v1:user:student:03', 'role' => 'Siswa', 'name' => 'Citra Lestari', 'identity_number' => '2026000003', 'email' => 'siswa.demo.03@eduva.local'],
            ['key' => 'demo:v1:user:student:04', 'role' => 'Siswa', 'name' => 'Daffa Pratama', 'identity_number' => '2026000004', 'email' => 'siswa.demo.04@eduva.local'],
            ['key' => 'demo:v1:user:student:05', 'role' => 'Siswa', 'name' => 'Eka Wulandari', 'identity_number' => '2026000005', 'email' => 'siswa.demo.05@eduva.local'],
            ['key' => 'demo:v1:user:student:06', 'role' => 'Siswa', 'name' => 'Farhan Maulana', 'identity_number' => '2026000006', 'email' => 'siswa.demo.06@eduva.local'],
            ['key' => 'demo:v1:user:student:07', 'role' => 'Siswa', 'name' => 'Gita Permata', 'identity_number' => '2026000007', 'email' => 'siswa.demo.07@eduva.local'],
            ['key' => 'demo:v1:user:student:08', 'role' => 'Siswa', 'name' => 'Hanif Kurniawan', 'identity_number' => '2026000008', 'email' => 'siswa.demo.08@eduva.local'],
            ['key' => 'demo:v1:user:student:09', 'role' => 'Siswa', 'name' => 'Intan Puspita', 'identity_number' => '2026000009', 'email' => 'siswa.demo.09@eduva.local'],
            ['key' => 'demo:v1:user:student:10', 'role' => 'Siswa', 'name' => 'Joko Firmansyah', 'identity_number' => '2026000010', 'email' => 'siswa.demo.10@eduva.local'],
            ['key' => 'demo:v1:user:student:11', 'role' => 'Siswa', 'name' => 'Kartika Ayu', 'identity_number' => '2026000011', 'email' => 'siswa.demo.11@eduva.local'],
            ['key' => 'demo:v1:user:student:12', 'role' => 'Siswa', 'name' => 'Luthfi Ramadhan', 'identity_number' => '2026000012', 'email' => 'siswa.demo.12@eduva.local'],
            ['key' => 'demo:v1:user:student:13', 'role' => 'Siswa', 'name' => 'Maya Safitri', 'identity_number' => '2026000013', 'email' => 'siswa.demo.13@eduva.local'],
            ['key' => 'demo:v1:user:student:14', 'role' => 'Siswa', 'name' => 'Naufal Akbar', 'identity_number' => '2026000014', 'email' => 'siswa.demo.14@eduva.local'],
            ['key' => 'demo:v1:user:student:15', 'role' => 'Siswa', 'name' => 'Olivia Anindya', 'identity_number' => '2026000015', 'email' => 'siswa.demo.15@eduva.local'],
            ['key' => 'demo:v1:user:student:16', 'role' => 'Siswa', 'name' => 'Putra Wijaya', 'identity_number' => '2026000016', 'email' => 'siswa.demo.16@eduva.local'],
            ['key' => 'demo:v1:user:student:17', 'role' => 'Siswa', 'name' => 'Qori Azzahra', 'identity_number' => '2026000017', 'email' => 'siswa.demo.17@eduva.local'],
            ['key' => 'demo:v1:user:student:18', 'role' => 'Siswa', 'name' => 'Rangga Mahendra', 'identity_number' => '2026000018', 'email' => 'siswa.demo.18@eduva.local'],
            ['key' => 'demo:v1:user:student:19', 'role' => 'Siswa', 'name' => 'Salsa Amelia', 'identity_number' => '2026000019', 'email' => 'siswa.demo.19@eduva.local'],
            ['key' => 'demo:v1:user:student:20', 'role' => 'Siswa', 'name' => 'Tegar Hidayat', 'identity_number' => '2026000020', 'email' => 'siswa.demo.20@eduva.local'],
            ['key' => 'demo:v1:user:student:21', 'role' => 'Siswa', 'name' => 'Vina Anggraini', 'identity_number' => '2026000021', 'email' => 'siswa.demo.21@eduva.local'],
        ];
    }

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new LogicException('Demo data tidak boleh dibuat pada environment production.');
        }

        $this->tracker = app(DemoDataTracker::class);
        $year = $this->tracker->model('demo:v1:academic-year', AcademicYear::class, fn () => AcademicYear::create([
            'name' => '2026/2027 Demo',
            'semester' => 'Ganjil',
            'is_active' => false,
            'start_date' => '2026-07-15',
            'end_date' => '2026-12-20',
            'status' => 'active',
        ]));

        $teachers = [];
        foreach (self::accountDefinitions() as $definition) {
            $user = $this->demoUser($definition);

            if ($definition['role'] === 'Guru') {
                $teachers[] = $user;
            }
        }

        $classes = $this->classes($year, $teachers);
        $this->learningData($year, $classes, $teachers);
    }

    private function demoUser(array $definition): User
    {
        return $this->tracker->model($definition['key'], User::class, function () use ($definition) {
            $suffix = 1;
            do {
                $identity = $suffix === 1 ? $definition['identity_number'] : $definition['identity_number'].'-'.$suffix;
                $email = $suffix === 1
                    ? $definition['email']
                    : str_replace('@', ".{$suffix}@", $definition['email']);
                $suffix++;
            } while (User::where('identity_number', $identity)->orWhere('email', $email)->exists());

            return User::create([
                'name' => $definition['name'],
                'identity_number' => $identity,
                'email' => $email,
                'password' => self::PASSWORD,
                'role' => $definition['role'] === 'Guru' ? 'guru' : 'siswa',
                'email_verified_at' => now(),
                'must_change_password' => false,
                'is_active' => true,
            ]);
        });
    }

    private function classes(AcademicYear $year, array $teachers): array
    {
        $definitions = [
            ['name' => '7A', 'level' => '7', 'department' => 'Umum'],
            ['name' => '7B', 'level' => '7', 'department' => 'Umum'],
            ['name' => '8A', 'level' => '8', 'department' => 'Umum'],
            ['name' => '8B', 'level' => '8', 'department' => 'Umum'],
            ['name' => '9A', 'level' => '9', 'department' => 'Umum'],
            ['name' => '10 IPA 1', 'level' => '10', 'department' => 'IPA'],
            ['name' => '10 IPS 1', 'level' => '10', 'department' => 'IPS'],
        ];

        $accounts = array_slice(self::accountDefinitions(), 2);
        $classes = [];

        foreach ($definitions as $classIndex => $definition) {
            $teacher = $teachers[$classIndex % count($teachers)];
            $class = $this->tracker->model('demo:v1:class:'.($classIndex + 1), SchoolClass::class, fn () => SchoolClass::create([
                'academic_year_id' => $year->id,
                'name' => 'DEMO '.$definition['name'],
                'level' => $definition['level'],
                'department' => $definition['department'],
                'homeroom_teacher_id' => $teacher->id,
                'status' => 'active',
            ]));

            $classStudents = [];
            for ($offset = 0; $offset < 3; $offset++) {
                $studentIndex = ($classIndex * 3) + $offset;
                $student = User::where('identity_number', $accounts[$studentIndex]['identity_number'])->first();
                $studentKey = $accounts[$studentIndex]['key'];
                $studentRecord = DB::table(DemoDataTracker::REGISTRY_TABLE)->where('record_key', $studentKey)->first();
                $student = $studentRecord ? User::findOrFail($studentRecord->record_id) : $student;

                if (! $student) {
                    throw new LogicException("Demo student [{$studentKey}] was not generated.");
                }

                $classStudents[] = $student;
                $this->tracker->model("demo:v1:history:{$classIndex}:{$studentIndex}", StudentClassHistory::class, fn () => StudentClassHistory::create([
                    'user_id' => $student->id,
                    'school_class_id' => $class->id,
                    'academic_year_id' => $year->id,
                    'status' => 'active',
                    'assigned_at' => now()->subMonths(2),
                    'notes' => 'Penempatan akun demonstrasi EDUVA.',
                ]));
            }

            $classes[] = [
                'model' => $class,
                'teacher' => $teacher,
                'students' => $classStudents,
                'definition' => $definition,
                'index' => $classIndex,
            ];
        }

        return $classes;
    }

    private function learningData(AcademicYear $year, array $classes, array $teachers): void
    {
        $subjects = [
            [
                'name' => 'Matematika',
                'topic' => 'Bilangan dan operasi hitung',
                'description' => 'Pembelajaran operasi bilangan, pecahan, dan pemecahan masalah.',
                'content' => '<h2>Tujuan Pembelajaran</h2><p>Siswa mampu menggunakan operasi hitung dan pecahan untuk menyelesaikan masalah sehari-hari.</p><h3>Materi Inti</h3><ul><li>Operasi bilangan bulat</li><li>Pecahan senilai</li><li>Strategi memeriksa hasil perhitungan</li></ul>',
                'questions' => [
                    ['text' => 'Berapakah hasil dari 24 dibagi 6?', 'options' => ['2', '3', '4', '5'], 'correct' => 2],
                    ['text' => 'Pecahan yang senilai dengan 1/2 adalah ...', 'options' => ['2/4', '1/3', '3/5', '2/3'], 'correct' => 0],
                ],
            ],
            [
                'name' => 'Bahasa Indonesia',
                'topic' => 'Teks dan kebahasaan',
                'description' => 'Pembelajaran gagasan pokok, kalimat efektif, dan pemahaman bacaan.',
                'content' => '<h2>Tujuan Pembelajaran</h2><p>Siswa mampu menemukan informasi utama dan menyampaikan gagasan dengan kalimat yang efektif.</p><h3>Materi Inti</h3><ul><li>Gagasan pokok dan gagasan pendukung</li><li>Kalimat efektif</li><li>Menyimpulkan isi bacaan</li></ul>',
                'questions' => [
                    ['text' => 'Gagasan utama yang dibahas dalam paragraf disebut ...', 'options' => ['Gagasan pokok', 'Kalimat penjelas', 'Kata penghubung', 'Keterangan waktu'], 'correct' => 0],
                    ['text' => 'Ciri kalimat efektif adalah ...', 'options' => ['Hemat dan jelas', 'Memakai banyak pengulangan', 'Tidak memiliki subjek', 'Selalu memakai istilah asing'], 'correct' => 0],
                ],
            ],
        ];

        $courseSequence = 0;
        foreach ($classes as $classData) {
            foreach ($subjects as $subjectIndex => $subject) {
                $courseSequence++;
                $teacher = $teachers[($classData['index'] + $subjectIndex) % count($teachers)];
                $courseKey = "demo:v1:course:{$classData['index']}:{$subjectIndex}";
                $course = $this->tracker->model($courseKey, Course::class, function () use ($courseSequence, $subject, $classData, $teacher, $year) {
                    return Course::create([
                    'title' => $subject['name'].' - '.$classData['definition']['name'].' (Demo)',
                    'description' => $subject['description'],
                    'teacher_id' => $teacher->id,
                    'school_class_id' => $classData['model']->id,
                    'academic_year_id' => $year->id,
                    'invitation_code' => $this->invitationCode($courseSequence),
                    'is_active' => true,
                    ]);
                });

                $this->tracker->pivot("demo:v1:teacher-assignment:{$classData['index']}:{$subjectIndex}", 'teacher_class_assignments', [
                    'teacher_id' => $teacher->id,
                    'school_class_id' => $classData['model']->id,
                    'course_id' => $course->id,
                    'academic_year_id' => $year->id,
                    'role_title' => 'Pengajar',
                ]);

                foreach ($classData['students'] as $studentOffset => $student) {
                    $this->tracker->pivot("demo:v1:enrollment:{$classData['index']}:{$subjectIndex}:{$studentOffset}", 'course_user', [
                        'course_id' => $course->id,
                        'user_id' => $student->id,
                    ]);
                }

                $this->createMaterialsAndAnnouncement($course, $teacher, $subject, $classData, $courseKey);
                $attendance = $this->createAttendance($course, $classData, $courseKey);
                $this->createAttendanceLogs($attendance, $classData['students'], $courseKey);
                $this->createQuizzes($course, $subject, $classData, $courseKey);
            }
        }
    }

    private function createMaterialsAndAnnouncement(Course $course, User $teacher, array $subject, array $classData, string $courseKey): void
    {
        foreach (['Materi Ringkas' => $subject['content'], 'Latihan Terbimbing' => '<p>Kerjakan latihan secara berurutan, tuliskan langkah berpikir, lalu diskusikan hasilnya bersama kelompok.</p>'] as $title => $content) {
            $materialSlug = $title === 'Materi Ringkas' ? 'materi' : 'latihan';
            $this->tracker->model("{$courseKey}:material:{$materialSlug}", Material::class, fn () => Material::create([
                'course_id' => $course->id,
                'topic' => $subject['topic'],
                'type' => 'page',
                'title' => $title.' - '.$subject['name'],
                'content' => $content,
                'order' => $materialSlug === 'materi' ? 1 : 2,
                'is_visible' => true,
            ]));
        }

        $this->tracker->model("{$courseKey}:announcement", Announcement::class, fn () => Announcement::create([
            'course_id' => $course->id,
            'user_id' => $teacher->id,
            'topic' => 'Informasi Pembelajaran',
            'content' => 'Selamat belajar di kelas demo '.$classData['definition']['name'].'. Silakan pelajari materi terlebih dahulu sebelum mengerjakan kuis.',
        ]));
    }

    private function createAttendance(Course $course, array $classData, string $courseKey): Attendance
    {
        return $this->tracker->model("{$courseKey}:attendance", Attendance::class, fn () => Attendance::create([
            'course_id' => $course->id,
            'school_class_id' => $classData['model']->id,
            'topic' => 'Pertemuan 1 - '.$classData['definition']['name'],
            'title' => 'Kehadiran Pembelajaran',
            'description' => 'Presensi simulasi untuk demonstrasi kegiatan belajar EDUVA.',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'is_active' => true,
            'order' => 1,
            'is_visible' => true,
        ]));
    }

    private function createAttendanceLogs(Attendance $attendance, array $students, string $courseKey): void
    {
        $statuses = ['hadir', 'hadir', 'izin'];

        foreach ($students as $index => $student) {
            $this->tracker->model("{$courseKey}:attendance-log:{$index}", AttendanceLog::class, fn () => AttendanceLog::create([
                'attendance_id' => $attendance->id,
                'user_id' => $student->id,
                'status' => $statuses[$index],
                'note' => $statuses[$index] === 'izin' ? 'Izin mengikuti kegiatan sekolah.' : null,
            ]));
        }
    }

    private function createQuizzes(Course $course, array $subject, array $classData, string $courseKey): void
    {
        foreach ([
            ['key' => 'kuis', 'title' => 'Kuis Pemahaman'],
            ['key' => 'ulangan', 'title' => 'Ulangan Harian'],
        ] as $quizIndex => $quizDefinition) {
            $quizKey = "{$courseKey}:quiz:{$quizDefinition['key']}";
            $quiz = $this->tracker->model($quizKey, Quiz::class, fn () => Quiz::create([
                'course_id' => $course->id,
                'topic' => $subject['topic'],
                'title' => $quizDefinition['title'].' - '.$classData['definition']['name'],
                'description' => 'Penilaian demonstrasi untuk mengukur pemahaman materi.',
                'type' => 'quiz',
                'duration' => 30,
                'start_time' => now()->subDay(),
                'deadline' => now()->addDays(30),
                'max_attempts' => 2,
                'allow_retake' => true,
                'grade_policy' => 'highest',
                'order' => $quizIndex + 1,
                'is_visible' => true,
                'detect_tab_switch' => false,
                'monitoring_policy' => ['enabled' => false],
            ]));

            $questions = [];
            foreach ($subject['questions'] as $questionIndex => $questionDefinition) {
                $questionKey = "{$quizKey}:question:{$questionIndex}";
                $question = $this->tracker->model($questionKey, Question::class, fn () => Question::create([
                    'quiz_id' => $quiz->id,
                    'question_text' => $questionDefinition['text'],
                    'type' => 'multiple_choice',
                    'points' => 50,
                    'explanation' => 'Periksa kembali konsep pada materi '.$subject['topic'].'.',
                ]));

                foreach ($questionDefinition['options'] as $optionIndex => $optionText) {
                    $this->tracker->model("{$questionKey}:option:{$optionIndex}", Option::class, fn () => Option::create([
                        'question_id' => $question->id,
                        'option_text' => $optionText,
                        'is_correct' => $optionIndex === $questionDefinition['correct'],
                    ]));
                }

                $questions[] = $question;
            }

            $this->createSubmissions($quiz, $questions, $classData['students'], $quizKey);
        }
    }

    private function createSubmissions(Quiz $quiz, array $questions, array $students, string $quizKey): void
    {
        foreach ($students as $studentIndex => $student) {
            $gradedAnswers = [];
            $earnedPoints = 0;
            $maximumPoints = 0;

            foreach ($questions as $questionIndex => $question) {
                $correctOption = $question->options()->where('is_correct', true)->firstOrFail();
                $wrongOption = $question->options()->where('is_correct', false)->firstOrFail();
                $selectedOption = $studentIndex === 2 && $questionIndex === 1
                    ? $wrongOption
                    : $correctOption;
                $isCorrect = (bool) $selectedOption->is_correct;
                $pointsEarned = $isCorrect ? (float) $question->points : 0;
                $earnedPoints += $pointsEarned;
                $maximumPoints += (float) $question->points;
                $gradedAnswers[$question->id] = [
                    'question_id' => $question->id,
                    'type' => $question->type,
                    'selected_option_id' => $selectedOption->id,
                    'selected_option_text' => $selectedOption->option_text,
                    'is_correct' => $isCorrect,
                    'points_earned' => $pointsEarned,
                    'max_points' => (float) $question->points,
                ];
            }

            $sessionKey = "{$quizKey}:session:{$studentIndex}";
            $session = $this->tracker->model($sessionKey, ExamSession::class, fn () => ExamSession::create([
                'quiz_id' => $quiz->id,
                'user_id' => $student->id,
                'attempt_number' => 1,
                'is_retake' => false,
                'started_at' => now()->subMinutes(20),
                'expires_at' => now()->addMinutes(10),
                'status' => 'in_progress',
            ]));

            $this->tracker->model("{$quizKey}:submission:{$studentIndex}", Submission::class, fn () => Submission::create([
                'quiz_id' => $quiz->id,
                'user_id' => $student->id,
                'exam_session_id' => $session->id,
                'attempt_number' => 1,
                'is_retake' => false,
                'answers' => $gradedAnswers,
                'score' => $maximumPoints > 0 ? (int) round($earnedPoints / $maximumPoints * 100) : 100,
            ]));

            if (! $session->submitted_at) {
                $session->forceFill([
                    'status' => 'submitted',
                    'completion_reason' => 'submitted',
                    'submitted_at' => now(),
                ])->save();
            }
        }
    }

    private function invitationCode(int $sequence): string
    {
        do {
            $code = 'D'.str_pad((string) $sequence, 9, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Course::where('invitation_code', $code)->exists());

        return $code;
    }
}
