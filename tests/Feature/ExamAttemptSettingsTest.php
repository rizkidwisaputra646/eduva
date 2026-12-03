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
