<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassTeacher;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Staff\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassTeacherAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Staff $teacher;
    private Grade $grade;
    private Section $section;
    private AcademicYear $academicYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authUser(['view-staff', 'edit-staff']);

        $this->teacher = Staff::factory()->teaching()->create();
        $this->grade = Grade::create(['name' => 'Grade 1', 'level' => 'school']);
        $this->section = Section::create(['name' => 'A']);
        $this->academicYear = AcademicYear::create(['name' => '2026', 'start_miti' => '2080/01/01', 'end_miti' => '2080/12/30']);

        $this->grade->sections()->attach($this->section->id);
    }

    public function test_index_returns_ok(): void
    {
        ClassTeacher::create([
            'staff_id' => $this->teacher->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $response = $this->get(route('class-teacher-assignment.index'));

        $response->assertOk();
    }

    public function test_create_page_loads(): void
    {
        $response = $this->get(route('class-teacher-assignment.create'));

        $response->assertOk();
    }

    public function test_store_creates_assignments(): void
    {
        $response = $this->from(route('class-teacher-assignment.create'))
            ->post(route('class-teacher-assignment.store'), [
                'academic_year_id' => $this->academicYear->id,
                'assignments' => [
                    [
                        'grade_id' => $this->grade->id,
                        'section_id' => $this->section->id,
                        'staff_id' => $this->teacher->id,
                    ],
                ],
            ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assign_class_teachers', [
            'staff_id' => $this->teacher->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->from(route('class-teacher-assignment.create'))
            ->post(route('class-teacher-assignment.store'), []);

        $response->assertRedirect(route('class-teacher-assignment.create'));
        $response->assertSessionHasErrors(['assignments', 'academic_year_id']);
    }

    public function test_update_modifies_assignment(): void
    {
        $assignment = ClassTeacher::create([
            'staff_id' => $this->teacher->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $newTeacher = Staff::factory()->teaching()->create();

        $response = $this->from(route('class-teacher-assignment.index'))
            ->put(route('class-teacher-assignment.update', $assignment), [
                'staff_id' => $newTeacher->id,
            ]);

        $response->assertRedirect(route('class-teacher-assignment.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assign_class_teachers', [
            'id' => $assignment->id,
            'staff_id' => $newTeacher->id,
        ]);
    }

    public function test_cancel_deactivates_assignment(): void
    {
        $assignment = ClassTeacher::create([
            'staff_id' => $this->teacher->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $response = $this->from(route('class-teacher-assignment.index'))
            ->post(route('class-teacher-assignment.cancel', $assignment), [
                'cancel_reason' => 'Teacher transferred to another grade.',
            ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assign_class_teachers', [
            'id' => $assignment->id,
            'status' => 'inactive',
            'cancel_reason' => 'Teacher transferred to another grade.',
        ]);
        $this->assertNotNull($assignment->fresh()->cancelled_at);
    }

    public function test_cancel_validates_reason(): void
    {
        $assignment = ClassTeacher::create([
            'staff_id' => $this->teacher->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $response = $this->from(route('class-teacher-assignment.index'))
            ->post(route('class-teacher-assignment.cancel', $assignment), [
                'cancel_reason' => 'N/A',
            ]);

        $response->assertSessionHasErrors('cancel_reason');
    }

    public function test_cancel_fails_on_already_cancelled(): void
    {
        $assignment = ClassTeacher::create([
            'staff_id' => $this->teacher->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'inactive',
        ]);

        $response = $this->from(route('class-teacher-assignment.index'))
            ->post(route('class-teacher-assignment.cancel', $assignment), [
                'cancel_reason' => 'Trying to cancel again.',
            ]);

        $response->assertSessionHasErrors('error');
    }

    public function test_prevents_duplicate_active_class_teacher_per_section(): void
    {
        ClassTeacher::create([
            'staff_id' => $this->teacher->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $anotherTeacher = Staff::factory()->teaching()->create();

        $response = $this->from(route('class-teacher-assignment.create'))
            ->post(route('class-teacher-assignment.store'), [
                'academic_year_id' => $this->academicYear->id,
                'assignments' => [
                    [
                        'grade_id' => $this->grade->id,
                        'section_id' => $this->section->id,
                        'staff_id' => $anotherTeacher->id,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors();
    }
}
