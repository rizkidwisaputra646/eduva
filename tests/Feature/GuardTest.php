<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\ExamLog;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guard_is_required_and_domain_events_are_session_scoped(): void
    {
        config(['exam.guard' => true]);
        $teacher = User::factory()->create(['role' => 'guru']);
        $student = User::factory()->create(['role' => 'siswa', 'is_active' => true]);
        $course = Course::create(['title' => 'A', 'description' => 'B', 'teacher_id' => $teacher->id]);
        $course->students()->attach($student);
        $quiz = Quiz::create(['course_id' => $course->id, 'title' => 'Quiz', 'type' => 'quiz', 'is_visible' => true,
            'monitoring_policy' => ['enabled' => false, 'threshold' => 80, 'require_seb' => true]]);
        $this->actingAs($teacher)->postJson("/guru/ujian/$quiz->id/monitoring/settings")->assertForbidden();
        $path = "/kuis/$quiz->id";
        $this->actingAs($student)->get("$path/kerjakan")->assertSee('Hubungkan Guard');
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $this->postJson("$path/start")->assertStatus(428);
        $this->getJson("$path/soal/0")->assertStatus(428);
        $this->postJson("$path/submit")->assertStatus(428);
        $this->postJson("$path/guard", [], ['User-Agent' => 'Android Chrome/132'])->assertForbidden();
        $headers = ['Origin' => 'chrome-extension://okdcoekcjjjopclhibeoeelkgefmjckn'];
        $challenge = fn () => $this->postJson("$path/guard", [], ['User-Agent' => 'Chrome/132'])->assertOk()->json('nonce');
        $nonce = $challenge();
        $this->postJson('/guard/verify', compact('nonce'))->assertForbidden();
        $this->postJson('/guard/verify', compact('nonce'), $headers)->assertOk()->assertJson(['active' => false]);
        $this->postJson('/guard/verify', compact('nonce'), $headers)->assertForbidden();
        $this->postJson("$path/start")->assertStatus(428);
        $proof = $this->postJson('/guard/verify', ['nonce' => $challenge(), 'start' => true], $headers)->assertOk()->json('proof');
        $this->postJson("$path/start", [], ['X-Guard-Start' => $proof])->assertOk();
        $this->postJson("$path/start", [], ['X-Guard-Start' => $proof])->assertStatus(428);
        $session = $quiz->examSessions()->firstOrFail();
        $this->assertTrue($session->policy_snapshot['enabled']);
        $this->assertSame('lock_exam', $session->policy_snapshot['threshold_action']);
        $this->assertSame(3, $session->policy_snapshot['threshold']);
        $this->postJson('/guard/verify', ['nonce' => $challenge(), 'domain' => 'example.org/private'], $headers)->assertUnprocessable();
        $this->postJson('/guard/verify', ['nonce' => $challenge(), 'domain' => 'example.org'], $headers)->assertOk();
        $event = ExamLog::where('event_type', 'GUARD_DOMAIN')->sole();
        $this->assertSame(['domain' => 'example.org'], $event->event_metadata);
        $this->assertFalse($event->counted);
        $this->assertSame($session->id, $event->exam_session_id);
        $this->actingAs($teacher)->get("/guru/ujian/$quiz->id/monitoring")->assertOk()->assertSee('EDUVA Guard');
        $this->getJson("/guru/ujian/$quiz->id/monitoring/data")->assertOk()
            ->assertJsonPath('sessions.0.guard', true)
            ->assertJsonPath('events.0.event_metadata.domain', 'example.org');
        $this->actingAs($student)->getJson("/guru/ujian/$quiz->id/monitoring/data")->assertForbidden();
        $stale = $challenge();
        $this->postJson("$path/guard/disconnect")->assertNoContent();
        $this->postJson('/guard/verify', ['nonce' => $stale], $headers)->assertStatus(409);
        $this->getJson("$path/soal/0")->assertStatus(428);
        $this->postJson('/guard/verify', ['nonce' => $challenge()], $headers)->assertOk();
        $this->travel(9)->seconds();
        $this->getJson("$path/soal/0")->assertStatus(428);
        $nonce = $challenge();
        $session->update(['submitted_at' => now(), 'status' => 'submitted']);
        $this->postJson('/guard/verify', compact('nonce'), $headers)->assertStatus(409);
    }
}
