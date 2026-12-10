<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\ExamSession;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamAttemptSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $student;
    private Course $course;
    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->create(['role' => 'guru']);
        $this->student = User::factory()->create(['role' => 'siswa']);
        $this->course = Course::create(['title' => 'Kelas Ujian', 'description' => 'Kelas pengujian', 'teacher_id' => $this->teacher->id]);
        $this->course->students()->attach($this->student);
        $this->quiz = Quiz::create([
            'course_id' => $this->course->id,
            'topic' => 'Pertemuan 1',
            'title' => 'Ujian Percobaan',
            'type' => 'quiz',
            'is_visible' => true,
            'max_attempts' => 2,
            'allow_retake' => true,
            'grade_policy' => 'highest',
        ]);
    }

    public function test_duplicate_start_click_returns_the_same_active_attempt(): void
    {
        $first = $this->actingAs($this->student)->postJson(route('kuis.start', $this->quiz->id))->assertOk();
        $second = $this->actingAs($this->student)->postJson(route('kuis.start', $this->quiz->id))->assertOk();

        $this->assertEquals($first->json('session_id'), $second->json('session_id'));
        $this->assertDatabaseCount('exam_sessions', 1);
    }

    public function test_ai_tutor_is_blocked_only_while_student_has_active_unexpired_quiz(): void
    {
        $session = ExamSession::create([
            'quiz_id' => $this->quiz->id,
            'user_id' => $this->student->id,
            'attempt_number' => 1,
            'started_at' => now(),
            'expires_at' => now()->addHour(),
            'status' => 'in_progress',
        ]);

        $this->actingAs($this->student)->get(route('ai-tutor.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($this->student)->postJson(route('ai-tutor.chat'), [])->assertForbidden();

        $session->update(['expires_at' => now()->subSecond()]);
        $this->actingAs($this->student)->get(route('ai-tutor.index'))->assertOk();
        $this->actingAs($this->student)->postJson(route('ai-tutor.chat'), [])->assertUnprocessable();
    }

    public function test_shared_bank_packet_preserves_questions_images_navigation_and_grading(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $disk->put("quiz-media/{$this->quiz->id}/example.png", 'image');
        $ids = [];
        foreach (range(1, 4) as $i) {
            $q = $this->quiz->questions()->create(['type' => 'multiple_choice', 'points' => 10,
                'question_text' => "<p>Pertanyaan unik $i</p><img src=\"/quiz-media/{$this->quiz->id}/example.png\">"]);
            $q->options()->create(['option_text' => 'Jawaban', 'is_correct' => true]);
            $ids[] = $q->id;
        }
        $this->actingAs($this->student)->get(route('bank.index', $this->quiz))->assertForbidden();
        $this->actingAs($this->teacher)->post(route('bank.save', $this->quiz),
            ['ids' => $ids, 'topic' => 'Aljabar', 'difficulty' => 'sedang'])->assertSessionHasNoErrors();
        $target = $this->quiz->replicate();
        $target->save();
        $this->get(route('bank.index', $target))->assertOk()->assertSee('Aljabar');
        $this->post(route('bank.import', $target), ['ids' => \App\Models\BankQuestion::pluck('id')->all()])->assertSessionHasNoErrors();
        $this->post(route('bank.import', $target), ['ids' => \App\Models\BankQuestion::pluck('id')->all()])->assertSessionHasNoErrors();
        $this->assertSame(4, $target->questions()->count());
        $disk->assertExists("rich-content-media/{$target->course_id}/bank-{$this->quiz->id}-example.png");
        $this->post(route('bank.configure', $target), ['packet_size' => 2, 'forward_only' => 1])->assertSessionHasNoErrors();
        $student = $this->actingAs($this->student);
        $student->get(route('kuis.kerjakan', $target))->assertDontSee('Pertanyaan unik');
        $start = $student->postJson(route('kuis.start', $target))->assertOk();
        $session = ExamSession::findOrFail($start->json('session_id'));
        $this->assertCount(2, $session->question_packet);
        [$first, $second] = $session->question_packet;
        $target->questions()->delete();
        $student->get(route('kuis.kerjakan', $target))->assertOk()->assertSee(strip_tags($first['question_text']))->assertDontSee(strip_tags($second['question_text']));
        $student->getJson(route('kuis.question', [$target, 1]))->assertOk();
        $student->getJson(route('kuis.question', [$target, 0]))->assertStatus(409);
        $student->getJson(route('kuis.question', [$target, 2]))->assertNotFound();
        $student->post(route('kuis.submit', $target), ['answers' => [
            $first['id'] => $first['options'][0]['id'], $second['id'] => $second['options'][0]['id'],
        ]])->assertRedirect();
        $submission = $target->submissions()->sole();
        $this->assertEquals(100, $submission->score);
        $this->assertCount(2, $submission->answers);
    }

    public function test_teacher_can_compare_two_submitted_essays_with_verified_quotes(): void
    {
        $other = User::factory()->create(['role' => 'siswa']);
        $common = 'Simpan data dalam tabel';
        $submissions = collect([$this->student, $other])->map(fn ($student) =>
            $this->quiz->submissions()->create(['user_id' => $student->id, 'answers' => [
                18 => ['type' => 'essay', 'text_answer' => $common.' untuk laporan.'],
            ]])
        );
        $comparison = ['question' => 18, 'a' => $submissions[0]->id, 'b' => $submissions[1]->id];
        $this->actingAs($this->student)->post(route('essays.compare', $this->quiz), $comparison)->assertForbidden();
        $this->mock(\App\Services\GeminiService::class)
            ->shouldReceive('generateJson')->once()->andReturn(['success' => true, 'content' => json_encode([
                'alasan' => 'Keduanya menggunakan contoh penyimpanan yang sama.', 'kutipan_a' => $common, 'kutipan_b' => $common,
            ])]);
        $this->actingAs($this->teacher)->get(route('essays.review', $this->quiz))->assertOk()->assertSee($other->name);
        $this->post(route('essays.compare', $this->quiz), $comparison)->assertOk()->assertSee('Keduanya menggunakan contoh');
    }

    public function test_question_and_option_order_stays_stable_during_attempt(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $question = Question::create([
                'quiz_id' => $this->quiz->id,
                'question_text' => 'Pertanyaan '.$i,
                'type' => 'multiple_choice',
                'points' => 1,
            ]);
            for ($j = 0; $j < 4; $j++) {
                Option::create(['question_id' => $question->id, 'option_text' => 'Opsi '.$i.'-'.$j, 'is_correct' => $j === 0]);
            }
        }

        $before = $this->actingAs($this->student)->get(route('kuis.kerjakan', $this->quiz))->assertOk()->viewData('quiz');
        $order = $before->questions->pluck('id')->all();
        $options = $before->questions->mapWithKeys(fn ($question) => [$question->id => $question->options->pluck('id')->all()])->all();
        $this->actingAs($this->student)->postJson(route('kuis.start', $this->quiz))->assertOk();
        $after = $this->actingAs($this->student)->get(route('kuis.kerjakan', $this->quiz))->assertOk()->viewData('quiz');

        $this->assertSame($order, $after->questions->pluck('id')->all());
        $this->assertSame($options, $after->questions->mapWithKeys(fn ($question) => [$question->id => $question->options->pluck('id')->all()])->all());
    }

    public function test_attempt_limit_is_enforced_and_previous_submission_is_preserved(): void
    {
        $question = Question::create([
            'quiz_id' => $this->quiz->id,
            'question_text' => '1 + 1',
            'type' => 'multiple_choice',
            'points' => 100,
        ]);
        $correct = Option::create(['question_id' => $question->id, 'option_text' => '2', 'is_correct' => true]);

        $sessionOne = ExamSession::create([
            'quiz_id' => $this->quiz->id,
            'user_id' => $this->student->id,
            'attempt_number' => 1,
            'started_at' => now(),
            'status' => 'in_progress',
        ]);
        $this->actingAs($this->student)->post(route('kuis.submit', $this->quiz->id), [
            'answers' => [$question->id => (string) $correct->id],
        ]);
        $this->assertDatabaseCount('submissions', 1);

        $sessionTwo = $this->actingAs($this->student)->postJson(route('kuis.start', $this->quiz->id))->assertOk();
        $this->assertDatabaseCount('exam_sessions', 2);

        $this->actingAs($this->student)->post(route('kuis.submit', $this->quiz->id), [
            'answers' => [$question->id => (string) $correct->id],
        ]);

        $this->assertDatabaseCount('submissions', 2);
        $this->assertEquals(100, $this->quiz->effectiveScoreForUser($this->student->id));

        $this->actingAs($this->student)->postJson(route('kuis.start', $this->quiz->id))
            ->assertStatus(400);
    }

    public function test_teacher_can_reopen_quiz_for_selected_student(): void
    {
        $response = $this->actingAs($this->teacher)->post(route('quizzes.reopen', $this->quiz->id), [
            'participant_scope' => 'selected',
            'student_ids' => [$this->student->id],
            'attempt_limit' => 3,
            'allow_retake' => 1,
            'grade_policy' => 'latest',
            'start_time' => now()->subMinute()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'deadline' => now()->addHour()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'duration_hours' => 1,
            'duration_minutes' => 0,
        ]);
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('exam_attempt_windows', [
            'quiz_id' => $this->quiz->id,
            'user_id' => $this->student->id,
            'attempt_limit' => 3,
            'is_active' => 1,
        ]);
        $settings = $this->quiz->effectiveAttemptSettings($this->student->id);
        $this->assertEquals(3, $settings['max_attempts']);
        $this->assertTrue($settings['allow_retake']);
        $this->assertEquals('latest', $settings['grade_policy']);
        $this->assertEquals(60, $settings['duration']);
        $this->actingAs($this->student)->postJson(route('kuis.start', $this->quiz->id))
            ->assertOk();
    }

    public function test_reopened_quiz_rejects_access_before_window_and_accepts_during_window(): void
    {
        $this->actingAs($this->teacher)->post(route('quizzes.reopen', $this->quiz->id), [
            'participant_scope' => 'selected',
            'student_ids' => [$this->student->id],
            'attempt_limit' => 3,
            'allow_retake' => 1,
            'grade_policy' => 'highest',
            'start_time' => now()->addHour()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'deadline' => now()->addHours(2)->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'duration_hours' => 0,
            'duration_minutes' => 30,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->student)->get(route('kuis.kerjakan', $this->quiz->id))
            ->assertForbidden();

        $this->quiz->attemptWindows()->where('user_id', $this->student->id)->update([
            'start_time' => now()->subMinute(),
        ]);

        $this->actingAs($this->student)->postJson(route('kuis.start', $this->quiz->id))
            ->assertOk();
    }

    public function test_attempt_settings_reject_deadline_before_start_time(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('quizzes.attempt-settings', $this->quiz->id), [
                'max_attempts' => 2,
                'allow_retake' => 1,
                'grade_policy' => 'highest',
                'start_time' => '2026-12-10T12:00',
                'deadline' => '2026-12-10T11:59',
                'duration_hours' => 0,
                'duration_minutes' => 30,
            ])
            ->assertSessionHasErrors('deadline');
    }

    public function test_quiz_update_rejects_deadline_before_start_time(): void
    {
        $this->actingAs($this->teacher)
            ->put(route('quizzes.update', $this->quiz->id), [
                'topic' => 'Pertemuan 1',
                'title' => 'Ujian Percobaan',
                'start_time' => '2026-12-10T12:00',
                'deadline' => '2026-12-10T11:59',
                'duration_hours' => 0,
                'duration_minutes' => 30,
            ])
            ->assertSessionHasErrors('deadline');
    }
}
