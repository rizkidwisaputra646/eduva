<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\ExamSession;
use App\Models\Material;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudyTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_limit_stops_requests_before_contacting_gemini(): void
    {
        config(['services.gemini.key' => 'fake-key']);
        Http::fake();
        $student = User::factory()->create(['role' => 'siswa', 'is_active' => true]);
        $this->actingAs($student);
        \Illuminate\Support\Facades\RateLimiter::increment("gemini:user:$student->id", 3600, 40);
        $reply = app(\App\Services\GeminiService::class)->generateJson('Test', 'Test');
        $this->assertFalse($reply['success']);
        $this->assertStringContainsString('40', $reply['error']);
        Http::assertNothingSent();
    }

    public function test_study_guides_are_private_cached_and_locked_during_exams(): void
    {
        config(['services.gemini.key' => 'fake-key']);
        $card = ['question' => 'Latihan', 'answer' => 'Pembahasan'];
        $guide = ['summary' => 'Hasil privat', 'insight' => 'Saran', 'cards' => [$card], 'practice' => [$card]];
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode($guide)]]]]]])]);
        $teacher = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'siswa', 'is_active' => true]);
        $course = Course::create(['title' => 'Fisika', 'description' => 'Test', 'teacher_id' => $teacher->id, 'invitation_code' => 'ABC123', 'is_active' => true]);
        $material = Material::create(['title' => 'Energi', 'topic' => 'Energi', 'type' => 'page', 'course_id' => $course->id, 'content' => 'Sumber energi', 'is_visible' => true]);
        $params = ['course' => $course->id, 'material' => $material->id];
        $url = route('study.index', $params);
        $this->actingAs($student)->get($url)->assertForbidden();
        $course->students()->attach($student);
        $this->post(route('study.generate'), $params)->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Hasil privat');
        $this->post(route('study.generate'), $params)->assertRedirect();
        Http::assertSentCount(1);
        $this->actingAs($teacher)->get($url)->assertOk()->assertDontSee('Hasil privat');
        $material->update(['is_visible' => false]);
        $this->actingAs($student)->get($url)->assertForbidden();
        $material->update(['is_visible' => true]);
        $quiz = Quiz::create(['course_id' => $course->id, 'type' => 'quiz', 'title' => 'Tes']);
        ExamSession::create(['quiz_id' => $quiz->id, 'user_id' => $student->id, 'status' => 'in_progress', 'started_at' => now(), 'expires_at' => now()->addHour()]);
        $this->get($url)->assertForbidden();
        $this->post(route('study.generate'), $params)->assertForbidden();
        Http::assertSentCount(1);
    }
}
