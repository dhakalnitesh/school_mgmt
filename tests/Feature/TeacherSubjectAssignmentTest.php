<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Staff\Staff;
use App\Models\Subject;
use App\Models\TeacherSubjectAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherSubjectAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Staff $teacher;
    private Grade $grade;
    private Section $section;
    private Subject $subject;
    private AcademicYear $academicYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authUser(['view-staff', 'edit-staff']);

        $this->teacher = Staff::factory()->teaching()->create();
        $this->grade = Grade::create(['name' => 'Grade 1', 'level' => 'school']);
        $this->section = Section::create(['name' => 'A']);
        $this->subject = Subject::create(['name' => 'Mathematics']);
        $this->academicYear = AcademicYear::create(['name' => '2026', 'start_miti' => '2080/01/01', 'end_miti' => '2080/12/30']);

        $this->grade->subjects()->attach($this->subject->id);
        $this->grade->sections()->attach($this->section->id);
    }

    public function test_index_returns_ok(): void
    {
        TeacherSubjectAssignment::create([
            'staff_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $response = $this->get(route('teacher-subject-assignment.index'));

        $response->assertOk();
    }

    public function test_create_page_loads(): void
    {
        $response = $this->get(route('teacher-subject-assignment.create'));

        $response->assertOk();
    }

    public function test_store_creates_assignments(): void
    {
        $response = $this->from(route('teacher-subject-assignment.create'))
            ->post(route('teacher-subject-assignment.store'), [
                'academic_year_id' => $this->academicYear->id,
                'grade_id' => $this->grade->id,
                'section_id' => $this->section->id,
                'assignments' => [
                    [
                        'subject_id' => $this->subject->id,
                        'staff_id' => $this->teacher->id,
                        'shift' => 'Morning',
                        'periods_per_week' => 5,
                    ],
                ],
            ]);

        $response->assertRedirect(route('teacher-subject-assignment.create', [
            'academic_year_id' => $this->academicYear->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
        ]));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assign_teacher_subject', [
            'staff_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->from(route('teacher-subject-assignment.create'))
            ->post(route('teacher-subject-assignment.store'), []);

        $response->assertRedirect(route('teacher-subject-assignment.create'));
        $response->assertSessionHasErrors(['assignments', 'academic_year_id', 'grade_id']);
    }

    public function test_update_modifies_assignment(): void
    {
        $assignment = TeacherSubjectAssignment::create([
            'staff_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
            'periods_per_week' => 3,
        ]);

        $newTeacher = Staff::factory()->teaching()->create();

        $response = $this->from(route('teacher-subject-assignment.index'))
            ->put(route('teacher-subject-assignment.update', $assignment), [
                'staff_id' => $newTeacher->id,
                'periods_per_week' => 6,
            ]);

        $response->assertRedirect(route('teacher-subject-assignment.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assign_teacher_subject', [
            'id' => $assignment->id,
            'staff_id' => $newTeacher->id,
            'periods_per_week' => 6,
        ]);
    }

    public function test_cancel_deactivates_assignment(): void
    {
        $assignment = TeacherSubjectAssignment::create([
            'staff_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $response = $this->from(route('teacher-subject-assignment.index'))
            ->post(route('teacher-subject-assignment.cancel', $assignment), [
                'cancel_reason' => 'Teacher resigned from the position.',
            ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assign_teacher_subject', [
            'id' => $assignment->id,
            'status' => 'inactive',
            'cancel_reason' => 'Teacher resigned from the position.',
        ]);
        $this->assertNotNull($assignment->fresh()->cancelled_at);
    }

    public function test_cancel_validates_reason(): void
    {
        $assignment = TeacherSubjectAssignment::create([
            'staff_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $response = $this->from(route('teacher-subject-assignment.index'))
            ->post(route('teacher-subject-assignment.cancel', $assignment), [
                'cancel_reason' => 'No',
            ]);

        $response->assertRedirect(route('teacher-subject-assignment.index'));
        $response->assertSessionHasErrors('cancel_reason');
    }

    public function test_cancel_fails_on_already_cancelled(): void
    {
        $assignment = TeacherSubjectAssignment::create([
            'staff_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'inactive',
        ]);

        $response = $this->from(route('teacher-subject-assignment.index'))
            ->post(route('teacher-subject-assignment.cancel', $assignment), [
                'cancel_reason' => 'Trying to cancel again.',
            ]);

        $response->assertSessionHasErrors('error');
    }

    public function test_index_filters_by_academic_year(): void
    {
        $ay2 = AcademicYear::create(['name' => '2027', 'start_miti' => '2081/01/01', 'end_miti' => '2081/12/30']);

        TeacherSubjectAssignment::create([
            'staff_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $response = $this->get(route('teacher-subject-assignment.index', [
            'academic_year_id' => $ay2->id,
        ]));

        $response->assertOk();
    }
}
