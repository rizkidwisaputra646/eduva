<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\ActivityLog;
use App\Models\ExamSession;
use App\Models\Option;
use App\Models\Question;
use App\Models\Material;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\DemoDataTracker;
use App\Services\ExamMonitoringService;
use App\Services\GeminiService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Mockery;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoDataGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_is_idempotent_and_does_not_overwrite_existing_accounts(): void
    {
        $existingTeacher = User::factory()->create([
            'name' => 'Guru yang Sudah Ada',
            'role' => 'guru',
            'identity_number' => '198705152026011001',
            'email' => 'guru.demo.01@eduva.local',
        ]);

        $this->assertSame(0, Artisan::call('demo:generate'));
        $this->assertStringContainsString(DemoDataSeeder::PASSWORD, Artisan::output());
        $firstCounts = app(DemoDataTracker::class)->countByTable()->all();
        $this->assertSame(0, Artisan::call('demo:generate'));

        $this->assertSame($firstCounts, app(DemoDataTracker::class)->countByTable()->all());
        $this->assertSame('Guru yang Sudah Ada', $existingTeacher->fresh()->name);
        $this->assertSame(2, User::where('role', 'guru')->where('identity_number', 'like', '1987%')->count());
        $this->assertSame(23, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'users')->count());
        $this->assertSame(7, SchoolClass::where('name', 'like', 'DEMO %')->count());
        $this->assertSame(14, Course::where('title', 'like', '%(Demo)')->count());
        $this->assertSame(['DEMO 7A', 'DEMO 7B', 'DEMO 8A', 'DEMO 8B', 'DEMO 9A', 'DEMO 10 IPA 1', 'DEMO 10 IPS 1'], SchoolClass::where('name', 'like', 'DEMO %')->orderBy('id')->pluck('name')->all());
        $this->assertSame(28, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'materials')->count());
        $this->assertSame(14, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'attendances')->count());
        $this->assertSame(42, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'attendance_logs')->count());
        $this->assertSame(28, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'quizzes')->count());
        $this->assertSame(56, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'questions')->count());
        $this->assertSame(224, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'options')->count());
        $demoClass = SchoolClass::where('name', 'DEMO 7A')->firstOrFail();
        $this->assertCount(3, $demoClass->students);
        $this->assertCount(2, $demoClass->courses);
        $this->assertSame(84, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'submissions')->count());
    }

    public function test_demo_accounts_can_log_in_and_see_role_specific_dashboard_data(): void
    {
        $this->artisan('demo:generate')->assertExitCode(0);

        $teacherDefinition = collect(DemoDataSeeder::accountDefinitions())->firstWhere('role', 'Guru');
        $studentDefinition = collect(DemoDataSeeder::accountDefinitions())->firstWhere('role', 'Siswa');
        $teacherRecord = DB::table(DemoDataTracker::REGISTRY_TABLE)->where('record_key', $teacherDefinition['key'])->firstOrFail();
        $studentRecord = DB::table(DemoDataTracker::REGISTRY_TABLE)->where('record_key', $studentDefinition['key'])->firstOrFail();
        $teacher = User::findOrFail($teacherRecord->record_id);
        $student = User::findOrFail($studentRecord->record_id);

        $this->post('/login', [
            'identity_number' => $teacher->identity_number,
            'password' => DemoDataSeeder::PASSWORD,
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->get(route('dashboard'))->assertOk()->assertViewHas('total_courses', 7);

        $this->post('/logout');
        $this->post('/login', [
            'identity_number' => $student->identity_number,
            'password' => DemoDataSeeder::PASSWORD,
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('total_courses', 2)
            ->assertViewHas('completed_tasks_count', 4);
    }

    public function test_clear_only_removes_generated_records_and_refuses_manual_references(): void
    {
        $existingTeacher = User::factory()->create(['role' => 'guru']);
        $existingCourse = Course::create([
            'title' => 'Mata Pelajaran Asli',
            'description' => 'Data manual yang harus dipertahankan.',
            'teacher_id' => $existingTeacher->id,
        ]);

        $this->artisan('demo:generate')->assertExitCode(0);
        $demoCourse = Course::where('title', 'Matematika - 7A (Demo)')->firstOrFail();
        $studentDefinition = collect(DemoDataSeeder::accountDefinitions())->firstWhere('role', 'Siswa');
        $studentRecord = DB::table(DemoDataTracker::REGISTRY_TABLE)->where('record_key', $studentDefinition['key'])->firstOrFail();
        $demoStudent = User::findOrFail($studentRecord->record_id);
        $this->post('/login', [
            'identity_number' => $demoStudent->identity_number,
            'password' => DemoDataSeeder::PASSWORD,
        ])->assertRedirect(route('dashboard', absolute: false));
        $authLogId = ActivityLog::where('user_id', $demoStudent->id)->where('action', 'auth.login')->value('id');
        $this->assertNotNull($authLogId);
        $this->post('/logout');

        $manualMaterial = Material::create([
            'course_id' => $demoCourse->id,
            'topic' => 'Materi manual',
            'type' => 'page',
            'title' => 'Materi buatan guru',
            'content' => 'Konten yang tidak dibuat generator.',
        ]);

        $this->artisan('demo:clear', ['--force' => true])->assertExitCode(1);
        $this->assertDatabaseHas('materials', ['id' => $manualMaterial->id]);
        $this->assertDatabaseHas('courses', ['id' => $demoCourse->id]);
        $this->assertDatabaseHas('courses', ['id' => $existingCourse->id]);

        $manualMaterial->delete();
        $this->artisan('demo:clear')
            ->expectsConfirmation('Hapus seluruh record yang tercatat sebagai data demo?', 'no')
            ->assertExitCode(0);
        $this->assertDatabaseHas('courses', ['id' => $demoCourse->id]);

        $this->artisan('demo:clear', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseMissing('courses', ['id' => $demoCourse->id]);
        $this->assertDatabaseHas('courses', ['id' => $existingCourse->id]);
        $this->assertDatabaseHas('users', ['id' => $existingTeacher->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $authLogId, 'user_id' => null]);
        $this->assertDatabaseCount(DemoDataTracker::REGISTRY_TABLE, 0);
    }

    public function test_demo_account_activity_is_tracked_and_cleared_without_removing_manual_data(): void
    {
        $manualTeacher = User::factory()->create(['role' => 'guru']);
        $manualCourse = Course::create([
            'title' => 'Kelas Asli',
            'description' => 'Kelas yang tidak boleh dihapus.',
            'teacher_id' => $manualTeacher->id,
            'invitation_code' => 'MANUAL01',
            'is_active' => true,
        ]);

        $this->artisan('demo:generate')->assertExitCode(0);

        $teacherDefinition = collect(DemoDataSeeder::accountDefinitions())->firstWhere('role', 'Guru');
        $studentDefinition = collect(DemoDataSeeder::accountDefinitions())->firstWhere('role', 'Siswa');
        $teacherRecord = DB::table(DemoDataTracker::REGISTRY_TABLE)->where('record_key', $teacherDefinition['key'])->firstOrFail();
        $studentRecord = DB::table(DemoDataTracker::REGISTRY_TABLE)->where('record_key', $studentDefinition['key'])->firstOrFail();
        $demoTeacher = User::findOrFail($teacherRecord->record_id);
        $demoStudent = User::findOrFail($studentRecord->record_id);
        $demoCourse = Course::where('title', 'Matematika - 7A (Demo)')->firstOrFail();

        $this->post('/login', [
            'identity_number' => $demoTeacher->identity_number,
            'password' => DemoDataSeeder::PASSWORD,
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->post(route('quizzes.store', $demoCourse), [
            'topic' => 'Latihan demonstrasi',
            'title' => 'Kuis buatan akun demo',
            'type' => 'quiz',
            'description' => 'Kuis tambahan untuk menguji cleanup.',
            'duration_hours' => 0,
            'duration_minutes' => 30,
        ])->assertRedirect();

        $quiz = Quiz::where('title', 'Kuis buatan akun demo')->firstOrFail();
        $this->post(route('questions.store', $quiz), [
            'question_text' => 'Berapakah 2 + 2?',
            'type' => 'multiple_choice',
            'points' => 100,
            'options' => ['4', '5'],
            'correct_option' => 0,
            'explanation' => 'Dua ditambah dua sama dengan empat.',
        ])->assertRedirect();

        $question = Question::where('quiz_id', $quiz->id)->firstOrFail();
        $correctOption = Option::where('question_id', $question->id)->where('is_correct', true)->firstOrFail();
        $this->assertDatabaseHas(DemoDataTracker::REGISTRY_TABLE, [
            'table_name' => 'quizzes',
            'record_id' => $quiz->id,
        ]);
        $this->assertDatabaseHas(DemoDataTracker::REGISTRY_TABLE, [
            'table_name' => 'questions',
            'record_id' => $question->id,
        ]);

        $this->post('/logout');
        $this->post('/login', [
            'identity_number' => $demoStudent->identity_number,
            'password' => DemoDataSeeder::PASSWORD,
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->post(route('kelas.join'), ['code' => $manualCourse->invitation_code])
            ->assertRedirect(route('kelas.show', $manualCourse->id, absolute: false));
        $membershipId = DB::table('course_user')
            ->where('user_id', $demoStudent->id)
            ->where('course_id', $manualCourse->id)
            ->value('id');
        $this->assertNotNull($membershipId);
        $this->assertDatabaseHas(DemoDataTracker::REGISTRY_TABLE, [
            'table_name' => 'course_user',
            'record_id' => $membershipId,
        ]);

        $sessionId = $this->postJson(route('kuis.start', $quiz->id))
            ->assertOk()
            ->json('session_id');
        $this->assertDatabaseHas(DemoDataTracker::REGISTRY_TABLE, [
            'table_name' => 'exam_sessions',
            'record_id' => $sessionId,
        ]);
        $examLog = app(ExamMonitoringService::class)->log(ExamSession::findOrFail($sessionId), 'PAGE_HIDDEN');
        $this->assertDatabaseHas(DemoDataTracker::REGISTRY_TABLE, [
            'table_name' => 'exam_logs',
            'record_id' => $examLog->id,
        ]);
        DB::table('exam_client_instances')->insert([
            'exam_session_id' => $sessionId,
            'instance_id' => (string) Str::uuid(),
            'last_seen_at' => now(),
        ]);
        DB::table('exam_monitoring_reviews')->insert([
            'exam_log_id' => $examLog->id,
            'reviewed_by' => $demoTeacher->id,
            'status' => 'reviewed',
            'note' => 'Tinjauan demonstrasi.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('kuis.submit', $quiz->id), [
            'answers' => [$question->id => (string) $correctOption->id],
        ])->assertRedirect();

        $submissionId = DB::table('submissions')->where('exam_session_id', $sessionId)->value('id');
        $this->assertNotNull($submissionId);
        $this->assertDatabaseHas(DemoDataTracker::REGISTRY_TABLE, [
            'table_name' => 'submissions',
            'record_id' => $submissionId,
        ]);

        $mockGemini = Mockery::mock(GeminiService::class);
        $mockGemini->shouldReceive('chat')->once()->andReturn([
            'success' => true,
            'content' => 'Jawaban AI untuk data demonstrasi.',
            'model' => 'mock-model',
            'error' => null,
        ]);
        $this->app->instance(GeminiService::class, $mockGemini);
        $conversationId = $this->postJson(route('ai-tutor.chat'), [
            'message' => 'Jelaskan materi ini.',
            'course_id' => $demoCourse->id,
        ])->assertOk()->json('conversation_id');
        $this->assertDatabaseHas(DemoDataTracker::REGISTRY_TABLE, [
            'table_name' => 'ai_conversations',
            'record_id' => $conversationId,
        ]);
        $this->assertGreaterThan(0, DB::table('ai_messages')->where('conversation_id', $conversationId)->count());

        foreach ([
            'exam_sessions' => [$sessionId],
            'submissions' => [$submissionId],
            'exam_logs' => [$examLog->id],
            'ai_conversations' => [$conversationId],
            'ai_messages' => DB::table('ai_messages')->where('conversation_id', $conversationId)->pluck('id')->all(),
        ] as $table => $recordIds) {
            DB::table(DemoDataTracker::REGISTRY_TABLE)
                ->where('table_name', $table)
                ->whereIn('record_id', $recordIds)
                ->delete();
        }

        $this->artisan('demo:clear', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseMissing('quizzes', ['id' => $quiz->id]);
        $this->assertDatabaseMissing('exam_sessions', ['id' => $sessionId]);
        $this->assertDatabaseMissing('submissions', ['id' => $submissionId]);
        $this->assertDatabaseMissing('exam_logs', ['id' => $examLog->id]);
        $this->assertDatabaseMissing('exam_monitoring_reviews', ['exam_log_id' => $examLog->id]);
        $this->assertDatabaseMissing('ai_conversations', ['id' => $conversationId]);
        $this->assertDatabaseMissing('exam_client_instances', ['exam_session_id' => $sessionId]);
        $this->assertDatabaseMissing('course_user', ['id' => $membershipId]);
        $this->assertDatabaseHas('courses', ['id' => $manualCourse->id]);
        $this->assertDatabaseHas('users', ['id' => $manualTeacher->id]);
        $this->assertDatabaseCount(DemoDataTracker::REGISTRY_TABLE, 0);

        $this->artisan('demo:generate')->assertExitCode(0);
        $this->assertSame(23, DB::table(DemoDataTracker::REGISTRY_TABLE)->where('table_name', 'users')->count());
    }

    public function test_clear_refuses_to_delete_demo_quiz_with_a_manual_student_attempt(): void
    {
        $manualStudent = User::factory()->create(['role' => 'siswa']);
        $this->artisan('demo:generate')->assertExitCode(0);

        $quizRecord = DB::table(DemoDataTracker::REGISTRY_TABLE)
            ->where('record_key', 'demo:v1:course:0:0:quiz:kuis')
            ->first();
        $this->assertNotNull($quizRecord);
        $manualSession = DB::table('exam_sessions')->insertGetId([
            'quiz_id' => $quizRecord->record_id,
            'user_id' => $manualStudent->id,
            'attempt_number' => 1,
            'is_retake' => false,
            'started_at' => now(),
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $blockers = app(DemoDataTracker::class)->clearPlan()['blockers'];
        $this->assertTrue($blockers->contains(fn ($blocker) => (
            $blocker['record'] === 'quizzes:'.$quizRecord->record_id
            && $blocker['referenced_by'] === 'exam_sessions'
            && (int) $blocker['child_id'] === $manualSession
        )));

        $this->artisan('demo:clear', ['--force' => true])
            ->expectsOutputToContain('exam_sessions')
            ->expectsOutputToContain('ID record terkait')
            ->assertExitCode(1);

        $this->assertDatabaseHas('exam_sessions', ['id' => $manualSession]);
        $this->assertDatabaseHas('quizzes', ['id' => $quizRecord->record_id]);
        $this->assertDatabaseHas('users', ['id' => $manualStudent->id]);
        $this->assertGreaterThan(0, DB::table(DemoDataTracker::REGISTRY_TABLE)->count());
    }
}
