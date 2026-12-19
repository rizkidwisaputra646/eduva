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

    public function test_chrome_package_includes_the_shield_without_native_permissions(): void
    {
        $student = User::factory()->create(['role' => 'siswa', 'is_active' => true]);
        $download = $this->actingAs($student)->get('/guard/download')->assertOk();
        $file = $download->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file));
        try {
            $manifest = json_decode($zip->getFromName('manifest.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('1.4.1', $manifest['version']);
            $this->assertSame([16, 32, 48, 128], array_keys($manifest['icons']));
            $this->assertSame([16, 32, 48], array_keys($manifest['action']['default_icon']));
            foreach ($manifest['icons'] as $size => $icon) {
                $image = getimagesizefromstring($zip->getFromName($icon));
                $this->assertSame([$size, $size, IMAGETYPE_PNG], array_slice($image, 0, 3));
                if ($size <= 48) {
                    $this->assertSame($icon, $manifest['action']['default_icon'][$size]);
                }
            }
            $this->assertStringContainsString('src="eduva.png"', $zip->getFromName($manifest['action']['default_popup']));
            $this->assertSame(IMAGETYPE_PNG, getimagesizefromstring($zip->getFromName('eduva.png'))[2]);
            $this->assertSame(['storage', 'scripting'], $manifest['permissions']);
            $this->assertSame(['tabs'], $manifest['optional_permissions']);
            $this->assertSame(['sites.js', 'shield.js', 'bridge.js'], $manifest['content_scripts'][0]['js']);
            $this->assertStringContainsString('eduvaShield', $zip->getFromName('shield.js'));
        } finally {
            $zip->close();
            unlink($file);
        }
    }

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
        $this->postJson('/guard/verify', ['nonce' => $nonce, 'screen' => ['screenshot']], $headers)->assertOk()->assertJson(['active' => false]);
        $this->assertDatabaseMissing('exam_logs', ['event_type' => 'GUARD_SHOT_HINT']);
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
        $this->postJson('/guard/verify', ['nonce' => $challenge(), 'screen' => ['other']], $headers)->assertUnprocessable();
        $this->postJson('/guard/verify', ['nonce' => $challenge(), 'screen' => ['print', 'print']], $headers)->assertUnprocessable();
        $payload = $this->postJson("$path/guard", [], ['User-Agent' => 'Chrome/132'])->assertOk()->json();
        $ref = $payload['exam']['reference'];
        $this->assertMatchesRegularExpression('/^[A-F0-9]{8}$/', $ref);
        $signals = ['nonce' => $payload['nonce'], 'screen' => ['screenshot', 'recording', 'capture_menu', 'print']];
        $this->postJson('/guard/verify', $signals, $headers)->assertOk();
        $this->postJson('/guard/verify', $signals, $headers)->assertForbidden();
        foreach (['GUARD_SHOT_HINT', 'GUARD_RECORD_HINT', 'GUARD_CAPTURE_MENU', 'GUARD_PRINT'] as $type) {
            $hint = ExamLog::where('event_type', $type)->sole();
            $this->assertFalse($hint->counted);
            $this->assertSame($session->id, $hint->exam_session_id);
        }
        $this->assertEquals(0, $session->refresh()->violation_count);
        $this->postJson('/guard/verify', ['nonce' => $challenge(), 'domain' => 'chatgpt.com.example.org'], $headers)->assertOk();
        $this->assertSame(['domain' => 'chatgpt.com.example.org'], ExamLog::latest('id')->first()->event_metadata);
        $this->postJson('/guard/verify', ['nonce' => $challenge(), 'domain' => 'web.whatsapp.com'], $headers)->assertOk();
        $this->actingAs($teacher)->get("/guru/ujian/$quiz->id/monitoring")->assertOk()->assertSee('EDUVA Guard');
        $this->getJson("/guru/ujian/$quiz->id/monitoring/data")->assertOk()
            ->assertJsonPath('sessions.0.guard', true)
            ->assertJsonPath('sessions.0.guard_reference', $ref)
            ->assertJsonPath('events.0.event_metadata.domain', 'web.whatsapp.com')
            ->assertJsonPath('events.0.event_metadata.app', 'WhatsApp Web');
        $this->get("/guru/ujian/$quiz->id/monitoring/export?format=print")->assertOk()->assertSee($ref)->assertSee('WhatsApp Web');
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
