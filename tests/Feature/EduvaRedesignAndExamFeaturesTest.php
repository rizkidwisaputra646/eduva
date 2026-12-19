<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\ExamSession;
use App\Models\Quiz;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\WordQuestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class EduvaRedesignAndExamFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $otherTeacher;
    private User $student;
    private User $unenrolledStudent;
    private Course $course;
    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'guru', 'identity_number' => '198501012010011001']);
        $this->otherTeacher = User::factory()->create(['role' => 'guru', 'identity_number' => '198601012010011002']);
        $this->student = User::factory()->create(['role' => 'siswa', 'identity_number' => '202401001']);
        $this->unenrolledStudent = User::factory()->create(['role' => 'siswa', 'identity_number' => '202401002']);

        $this->course = Course::create([
            'teacher_id' => $this->teacher->id,
            'title' => 'Matematika Lanjut',
            'description' => 'Kelas uji coba',
            'invitation_code' => 'MAT123',
            'color' => '#2563EB',
            'status' => 'active',
        ]);

        $this->course->students()->attach($this->student->id);

        $this->quiz = Quiz::create([
            'course_id' => $this->course->id,
            'topic' => 'Pertemuan 1',
            'title' => 'Ujian Tengah Semester',
            'type' => 'quiz',
            'duration' => 60,
            'detect_tab_switch' => true,
            'is_visible' => true,
        ]);
    }

    public function test_public_landing_page_and_login_page_render_cleanly(): void
    {
        $landing = $this->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('Belajar Lebih Cerdas.');
        $landing->assertSee('Mengajar Lebih Mudah.');
        $landing->assertSee('AI Tutor');

        $login = $this->get('/login');
        $login->assertStatus(200);
        $login->assertSee('Masuk ke Portal EDUVA');
        $login->assertSee('NIM / NIP / ID Pengguna');

        foreach ([$landing, $login] as $page) {
            $page->assertSee('aria-label="EDUVA"', false)
                ->assertSee(asset('favicon.ico'))
                ->assertSee(asset('apple-touch-icon.png'));
        }
    }

    public function test_exam_schedule_is_displayed_and_edited_in_jakarta_time(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-19 05:20:00', 'UTC'));
        $this->quiz->update(['start_time' => '2026-12-19 05:14:00', 'deadline' => '2026-12-19 08:14:00']);

        $this->actingAs($this->student)->get('/dashboard')->assertOk()->assertSee('19 Dec 2026, 15:14 WIB');
        $this->get("/kelas/{$this->course->id}")->assertOk()
            ->assertSee('19 Dec 2026, 12:14 WIB')->assertSee('19 Dec 2026, 15:14 WIB');
        $this->actingAs($this->teacher)->get("/kelas/{$this->course->id}")->assertOk()
            ->assertSee('name="start_time" value="2026-12-19T12:14"', false)
            ->assertSee('name="deadline" value="2026-12-19T15:14"', false);
    }

    public function test_teacher_and_student_media_upload_and_authorization(): void
    {
        Storage::fake('local');

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $image = UploadedFile::fake()->createWithContent('diagram.png', $pngBytes);

        // Unenrolled student & other teacher cannot upload
        $this->actingAs($this->unenrolledStudent)
            ->postJson(route('quizzes.media.upload', $this->quiz->id), ['image' => $image])
            ->assertStatus(403);

        $this->actingAs($this->otherTeacher)
            ->postJson(route('quizzes.media.upload', $this->quiz->id), ['image' => $image])
            ->assertStatus(403);

        // Course teacher uploads image
        $res = $this->actingAs($this->teacher)
            ->postJson(route('quizzes.media.upload', $this->quiz->id), ['image' => $image]);
        $res->assertStatus(200)->assertJsonStructure(['url', 'filename']);

        $filename = $res->json('filename');
        Storage::disk('local')->assertExists("quiz-media/{$this->quiz->id}/{$filename}");

        // Enrolled student & teacher can access media; unenrolled student gets 403
        $mediaUrl = route('quizzes.media.show', ['quiz' => $this->quiz->id, 'filename' => $filename]);
        $this->actingAs($this->teacher)->get($mediaUrl)->assertStatus(200);
        $this->actingAs($this->student)->get($mediaUrl)->assertStatus(200);
        $this->actingAs($this->unenrolledStudent)->get($mediaUrl)->assertStatus(403);

        $sharedImage = UploadedFile::fake()->createWithContent('materi.png', $pngBytes);
        $sharedUpload = $this->actingAs($this->otherTeacher)
            ->postJson(route('courses.rich-content-media.upload', $this->course->id), ['image' => $sharedImage]);
        $sharedUpload->assertStatus(403);

        $sharedImage = UploadedFile::fake()->createWithContent('materi.png', $pngBytes);
        $sharedUpload = $this->actingAs($this->teacher)
            ->postJson(route('courses.rich-content-media.upload', $this->course->id), ['image' => $sharedImage]);
        $sharedUpload->assertStatus(200)->assertJsonStructure(['url', 'filename']);
        $sharedFilename = $sharedUpload->json('filename');
        Storage::disk('local')->assertExists("rich-content-media/{$this->course->id}/{$sharedFilename}");
        $sharedMediaUrl = route('courses.rich-content-media.show', [
            'course' => $this->course->id,
            'filename' => $sharedFilename,
        ]);
        $this->actingAs($this->student)->get($sharedMediaUrl)->assertStatus(200);
        $this->actingAs($this->unenrolledStudent)->get($sharedMediaUrl)->assertStatus(403);

        // Enrolled student can upload essay image
        $studentImage = UploadedFile::fake()->createWithContent('jawaban.png', $pngBytes);
        $this->actingAs($this->student)
            ->postJson(route('kuis.essay-media.upload', $this->quiz->id), ['image' => $studentImage])
            ->assertStatus(200)
            ->assertJsonStructure(['url', 'filename']);
    }

    public function test_html_sanitizer_strips_xss_and_base64_while_preserving_rich_text_and_media(): void
    {
        $dirty = '<h1>Materi</h1><h2>Bagian</h2><h3>Subbagian</h3><p style="text-align: center"><strong>Hitung luas</strong> <u>digarisbawahi</u> <s>dicoret</s><script>alert(1)</script> <img src="data:image/png;base64,AAA" /> <img src="/quiz-media/1/abc.png" onerror="alert(2)" style="width: 50%; position: fixed;" /></p><ol><li>Langkah satu</li></ol><ul><li>Poin</li></ul><blockquote>Catatan</blockquote><a href="javascript:alert(1)">Tautan berbahaya</a><a href="https://eduva.id" target="_blank">Tautan aman</a><table><tbody><tr><th>Konsep</th><td>Rumus</td></tr></tbody></table>';
        $clean = HtmlSanitizer::sanitize($dirty);

        $this->assertStringContainsString('<h1>Materi</h1>', $clean);
        $this->assertStringContainsString('<h2>Bagian</h2>', $clean);
        $this->assertStringContainsString('<h3>Subbagian</h3>', $clean);
        $this->assertStringContainsString('<strong>Hitung luas</strong>', $clean);
        $this->assertStringContainsString('<u>digarisbawahi</u>', $clean);
        $this->assertStringContainsString('<s>dicoret</s>', $clean);
        $this->assertStringContainsString('text-align: center', $clean);
        $this->assertStringContainsString('<ol>', $clean);
        $this->assertStringContainsString('<ul>', $clean);
        $this->assertStringContainsString('<blockquote>Catatan</blockquote>', $clean);
        $this->assertStringContainsString('<table>', $clean);
        $this->assertStringContainsString('href="https://eduva.id"', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringNotContainsString('href="javascript:', $clean);
        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('data:image', $clean);
        $this->assertStringContainsString('/quiz-media/1/abc.png', $clean);
        $this->assertStringContainsString('width: 50%', $clean);
        $this->assertStringNotContainsString('position: fixed', $clean);

        $plainText = HtmlSanitizer::sanitize('Materi < penting & aman');
        $this->assertStringContainsString('Materi &lt; penting &amp; aman', $plainText);
        $this->assertSame($plainText, HtmlSanitizer::sanitize($plainText));
    }

    public function test_material_and_quiz_description_save_sanitized_rich_html(): void
    {
        $html = '<h2>Materi Terformat</h2><p>Penjelasan</p><table><tbody><tr><td>Isi</td></tr></tbody></table><script>alert(1)</script>';

        $this->actingAs($this->teacher)
            ->post(route('materials.store', $this->course->id), [
                'topic' => 'Pertemuan 1',
                'type' => 'page',
                'title' => 'Halaman Materi',
                'content' => $html,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('materials', [
            'course_id' => $this->course->id,
            'title' => 'Halaman Materi',
            'content' => '<h2>Materi Terformat</h2><p>Penjelasan</p><table><tbody><tr><td>Isi</td></tr></tbody></table>',
        ]);

        $this->actingAs($this->teacher)
            ->get(route('kelas.show', $this->course->id))
            ->assertOk()
            ->assertSee('<h2>Materi Terformat</h2>', false)
            ->assertSee('<table>', false)
            ->assertSee('Heading 1')
            ->assertSee('Sisipkan tautan')
            ->assertSee('Sisipkan tabel')
            ->assertSee('Urungkan');

        $this->actingAs($this->teacher)
            ->put(route('quizzes.update', $this->quiz->id), [
                'topic' => $this->quiz->topic,
                'title' => $this->quiz->title,
                'description' => '<h3>Petunjuk</h3><a href="javascript:alert(1)">Aman</a>',
                'duration_hours' => 1,
                'duration_minutes' => 0,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('quizzes', [
            'id' => $this->quiz->id,
            'description' => '<h3>Petunjuk</h3><a>Aman</a>',
        ]);
    }

    public function test_teacher_can_store_rich_text_question_and_image_only_options(): void
    {
        $res = $this->actingAs($this->teacher)->post(route('questions.store', $this->quiz->id), [
            'type' => 'multiple_choice',
            'points' => 15,
            'question_text' => '<p>Perhatikan <strong>grafik</strong> berikut:</p><p><img src="/quiz-media/' . $this->quiz->id . '/soal.png" /></p>',
            'options' => [
                0 => '<p><img src="/quiz-media/' . $this->quiz->id . '/optA.png" /></p>',
                1 => '<p>Opsi <em>B</em></p>',
            ],
            'correct_option' => 0,
            'explanation' => 'Grafik A tepat.',
        ]);

        $res->assertSessionHasNoErrors();
        $res->assertRedirect();

        $this->assertDatabaseHas('questions', [
            'quiz_id' => $this->quiz->id,
            'points' => 15,
        ]);

        $question = $this->quiz->questions()->with('options')->first();
        $this->assertStringContainsString('/quiz-media/' . $this->quiz->id . '/soal.png', $question->question_text);
        $this->assertStringContainsString('/quiz-media/' . $this->quiz->id . '/optA.png', $question->options->first()->option_text);
    }

    public function test_docx_import_extracts_embedded_images_to_authorized_storage(): void
    {
        Storage::fake('local');

        $tmpDocx = tempnam(sys_get_temp_dir(), 'eduva_docx_') . '.docx';
        $zip = new ZipArchive();
        $zip->open($tmpDocx, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/></Types>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId10" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image1.png"/></Relationships>');
        $zip->addFromString('word/media/image1.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $docXml = '<?xml version="1.0" encoding="UTF-8"?>
        <w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
          <w:body>
            <w:tbl>
              <w:tr>
                <w:tc><w:p><w:r><w:t>No</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>Pertanyaan</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>Pilihan A</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>Pilihan B</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>Kunci</w:t></w:r></w:p></w:tc>
              </w:tr>
              <w:tr>
                <w:tc><w:p><w:r><w:t>1</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>Amati gambar</w:t></w:r><w:r><a:blip r:embed="rId10"/></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>Benar</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>Salah</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>A</w:t></w:r></w:p></w:tc>
              </w:tr>
            </w:tbl>
          </w:body>
        </w:document>';
        $zip->addFromString('word/document.xml', $docXml);
        $zip->close();

        $service = app(WordQuestionService::class);
        $parsed = $service->parseDocx($tmpDocx, 'multiple_choice', $this->quiz->id);
        @unlink($tmpDocx);

        $this->assertTrue($parsed['success']);
        $this->assertCount(1, $parsed['questions']);
        $this->assertStringContainsString('/quiz-media/' . $this->quiz->id . '/', $parsed['questions'][0]['question_text']);
    }

    public function test_single_question_navigation_and_autosave_persist_across_refresh(): void
    {
        $q1 = $this->quiz->questions()->create([
            'question_text' => '<p>Soal 1</p>',
            'type' => 'multiple_choice',
            'points' => 10,
        ]);
        $opt1 = $q1->options()->create(['option_text' => '<p>Jawab A</p>', 'is_correct' => true]);
        $q1->options()->create(['option_text' => '<p>Jawab B</p>', 'is_correct' => false]);

        $q2 = $this->quiz->questions()->create([
            'question_text' => '<p>Soal 2 Esai</p>',
            'type' => 'essay',
            'points' => 20,
        ]);

        // Start session
        $this->actingAs($this->student)->postJson(route('kuis.start', $this->quiz->id))->assertStatus(200);

        // Autosave answers and flagged question
        $autosave = $this->actingAs($this->student)->postJson(route('kuis.autosave', $this->quiz->id), [
            'answers' => [
                $q1->id => (string) $opt1->id,
                $q2->id => '<p>Jawaban esai saya</p><script>bad()</script>',
            ],
            'flagged' => [$q2->id],
        ]);

        $autosave->assertStatus(200)->assertJson(['saved' => true]);

        $session = ExamSession::where('quiz_id', $this->quiz->id)->where('user_id', $this->student->id)->first();
        $this->assertEquals((string) $opt1->id, $session->draft_answers[$q1->id]);
        $this->assertEquals('<p>Jawaban esai saya</p>', $session->draft_answers[$q2->id]);
        $this->assertEquals([$q2->id], $session->draft_answers['_flagged']);

        // Reloading exam page shows navigation UI and restored draft
        $page = $this->actingAs($this->student)->get(route('kuis.kerjakan', $this->quiz->id));
        $page->assertStatus(200);
        $page->assertSee('Navigasi Soal');
        $page->assertSee('Tandai untuk Ditinjau');
        $page->assertSee('Jawaban esai saya');
    }

    public function test_teacher_can_configure_tab_switch_threshold_and_auto_submit_policy(): void
    {
        $res = $this->actingAs($this->teacher)->postJson("/guru/ujian/{$this->quiz->id}/monitoring/settings", [
            'enabled' => true,
            'threshold' => 4,
            'threshold_action' => 'auto_submit',
            'preset' => 'custom',
        ]);

        $res->assertStatus(200)->assertJson(['saved' => true]);

        $this->quiz->refresh();
        $this->assertTrue($this->quiz->detect_tab_switch);
        $this->assertEquals(4, $this->quiz->monitoring_policy['threshold']);
        $this->assertTrue($this->quiz->monitoring_policy['auto_submit']);
    }
}
