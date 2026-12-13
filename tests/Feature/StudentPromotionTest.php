<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPromotionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private AcademicYear $sourceYear;

    private AcademicYear $targetYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->teacher = User::factory()->create(['role' => 'guru', 'is_active' => true]);

        $this->sourceYear = AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'Genap',
            'is_active' => false,
            'status' => 'archived',
        ]);
        $this->targetYear = AcademicYear::create([
            'name' => '2027/2028',
            'semester' => 'Ganjil',
            'is_active' => true,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_review_dynamic_class_match_and_promote_student(): void
    {
        $sourceClass = $this->makeClass($this->sourceYear, '7A', '7', null, 'A');
        $targetClass = $this->makeClass($this->targetYear, '8A', '8', null, 'A');
        $student = $this->makeStudent('202601001');
        $history = $this->place($student, $sourceClass, $this->sourceYear);

        $preview = $this->actingAs($this->admin)->get(route('admin.academic.promotions.index', [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
        ]));

        $preview->assertOk();
        $preview->assertSee('8A');
        $preview->assertSee('Naik kelas');

        $response = $this->actingAs($this->admin)->post(route('admin.academic.promotions.process'), [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
            'decisions_json' => json_encode([
                $student->id => [
                    'action' => 'promote',
                    'target_class_id' => $targetClass->id,
                    'notes' => '',
                ],
            ], JSON_THROW_ON_ERROR),
        ]);

        $response->assertRedirect(route('admin.academic.promotions.index', [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
        ]));
        $this->assertDatabaseHas('student_class_histories', [
            'id' => $history->id,
            'status' => 'moved',
        ]);
        $this->assertDatabaseHas('student_class_histories', [
            'user_id' => $student->id,
            'school_class_id' => $targetClass->id,
            'academic_year_id' => $this->targetYear->id,
            'status' => 'active',
        ]);
    }

    public function test_missing_class_match_requires_manual_selection_and_student_can_be_graduated(): void
    {
        $sourceClass = $this->makeClass($this->sourceYear, '12 TKJ-1', '12', 'TKJ', '1');
        $this->makeClass($this->targetYear, '1A', '1', null, 'A');
        $student = $this->makeStudent('202601002');
        $history = $this->place($student, $sourceClass, $this->sourceYear);

        $preview = $this->actingAs($this->admin)->get(route('admin.academic.promotions.index', [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
        ]));
        $preview->assertOk();
        $preview->assertSee('Pasangan kelas tujuan tidak ditemukan');

        $response = $this->actingAs($this->admin)->post(route('admin.academic.promotions.process'), [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
            'students' => [
                $student->id => [
                    'action' => 'graduate',
                    'target_class_id' => '',
                    'notes' => 'Lulus tahun ini',
                ],
            ],
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('student_class_histories', [
            'id' => $history->id,
            'status' => 'graduated',
            'notes' => 'Lulus: Lulus tahun ini',
        ]);
        $this->assertDatabaseMissing('student_class_histories', [
            'user_id' => $student->id,
            'academic_year_id' => $this->targetYear->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_admin_can_confirm_manual_promotion_when_optional_department_metadata_does_not_match(): void
    {
        $sourceClass = $this->makeClass($this->sourceYear, '11 TKJ-1', '11', 'TKJ', '1');
        $targetClass = $this->makeClass($this->targetYear, '12 Kelas 1', '12', null, '1');
        $student = $this->makeStudent('202601007');
        $this->place($student, $sourceClass, $this->sourceYear);

        $preview = $this->actingAs($this->admin)->get(route('admin.academic.promotions.index', [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
        ]));
        $preview->assertOk();
        $preview->assertSee('Pasangan kelas tujuan tidak ditemukan');

        $this->actingAs($this->admin)->post(route('admin.academic.promotions.process'), [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
            'students' => [
                $student->id => [
                    'action' => 'promote',
                    'target_class_id' => $targetClass->id,
                ],
            ],
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('student_class_histories', [
            'user_id' => $student->id,
            'school_class_id' => $targetClass->id,
            'academic_year_id' => $this->targetYear->id,
            'status' => 'active',
        ]);
    }

    public function test_processing_rolls_back_all_students_when_a_target_is_invalid(): void
    {
        $sourceClass = $this->makeClass($this->sourceYear, '7A', '7', null, 'A');
        $targetClass = $this->makeClass($this->targetYear, '8A', '8', null, 'A');
        $firstStudent = $this->makeStudent('202601003');
        $secondStudent = $this->makeStudent('202601004');
        $firstHistory = $this->place($firstStudent, $sourceClass, $this->sourceYear);
        $secondHistory = $this->place($secondStudent, $sourceClass, $this->sourceYear);

        $response = $this->actingAs($this->admin)->from(route('admin.academic.promotions.index'))->post(route('admin.academic.promotions.process'), [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
            'students' => [
                $firstStudent->id => [
                    'action' => 'promote',
                    'target_class_id' => $targetClass->id,
                ],
                $secondStudent->id => [
                    'action' => 'promote',
                    'target_class_id' => 999999,
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.academic.promotions.index'));
        $this->assertDatabaseHas('student_class_histories', ['id' => $firstHistory->id, 'status' => 'active']);
        $this->assertDatabaseHas('student_class_histories', ['id' => $secondHistory->id, 'status' => 'active']);
        $this->assertDatabaseMissing('student_class_histories', [
            'academic_year_id' => $this->targetYear->id,
            'status' => 'active',
        ]);
    }

    public function test_leaving_a_class_requires_a_reason_and_closes_the_old_placement(): void
    {
        $sourceClass = $this->makeClass($this->sourceYear, '8B', '8', null, 'B');
        $student = $this->makeStudent('202601006');
        $history = $this->place($student, $sourceClass, $this->sourceYear);

        $payload = [
            'source_year_id' => $this->sourceYear->id,
            'target_year_id' => $this->targetYear->id,
            'students' => [
                $student->id => [
                    'action' => 'leave',
                    'target_class_id' => '',
                    'notes' => '',
                ],
            ],
        ];

        $this->actingAs($this->admin)
            ->from(route('admin.academic.promotions.index'))
            ->post(route('admin.academic.promotions.process'), $payload)
            ->assertSessionHasErrors("students.{$student->id}.notes");

        $payload['students'][$student->id]['notes'] = 'Pindah sekolah';
        $this->actingAs($this->admin)
            ->post(route('admin.academic.promotions.process'), $payload)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('student_class_histories', [
            'id' => $history->id,
            'status' => 'moved',
            'notes' => 'Keluar dari rombel: Pindah sekolah',
        ]);
        $this->assertDatabaseMissing('student_class_histories', [
            'user_id' => $student->id,
            'academic_year_id' => $this->targetYear->id,
            'status' => 'active',
        ]);
    }

    public function test_non_admin_cannot_access_student_promotion(): void
    {
        $teacherResponse = $this->actingAs($this->teacher)->get(route('admin.academic.promotions.index'));
        $teacherResponse->assertForbidden();

        $student = $this->makeStudent('202601005');
        $processResponse = $this->actingAs($student)->post(route('admin.academic.promotions.process'), []);
        $processResponse->assertForbidden();
    }

    private function makeClass(AcademicYear $year, string $name, string $level, ?string $department, ?string $section): SchoolClass
    {
        return SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => $name,
            'level' => $level,
            'department' => $department,
            'section' => $section,
            'status' => 'active',
        ]);
    }

    private function makeStudent(string $identityNumber): User
    {
        return User::factory()->create([
            'role' => 'siswa',
            'identity_number' => $identityNumber,
            'is_active' => true,
        ]);
    }

    private function place(User $student, SchoolClass $schoolClass, AcademicYear $year): StudentClassHistory
    {
        return StudentClassHistory::create([
            'user_id' => $student->id,
            'school_class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'status' => 'active',
            'assigned_at' => now(),
        ]);
    }
}
