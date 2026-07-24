<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradeSubjectMark;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GradeSubjectMarkTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Grade $grade;
    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-subject', 'create-subject', 'edit-subject']);

        $this->year = AcademicYear::factory()->create();
        $this->grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $this->subject = Subject::create(['name' => 'English', 'code' => 'ENG']);
    }

    public function test_index_returns_ok(): void
    {
        $this->get(route('marks.index'))->assertOk();
    }

    public function test_index_filters_by_academic_year_and_grade(): void
    {
        GradeSubjectMark::create([
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'full_marks_th' => 100,
            'pass_marks_th' => 40,
        ]);

        $response = $this->get(route('marks.index', [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
        ]));
        $response->assertOk();
    }

    public function test_create_shows_subjects_with_filters(): void
    {
        GradeSubjectMark::create([
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'full_marks_th' => 100,
            'pass_marks_th' => 40,
        ]);

        $response = $this->get(route('marks.create', [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
        ]));
        $response->assertOk();
    }

    public function test_store_or_update_saves_marks(): void
    {
        $this->post(route('marks.storeOrUpdate'), [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'subjects' => [
                [
                    'subject_id' => $this->subject->id,
                    'credit_hour' => 5,
                    'theory_fm' => 100,
                    'theory_pm' => 40,
                    'practical_fm' => null,
                    'practical_pm' => null,
                ],
            ],
        ]);

        $this->assertDatabaseHas('grade_subject_marks', [
            'subject_id' => $this->subject->id,
            'grade_id' => $this->grade->id,
            'full_marks_th' => 100,
        ]);
    }

    public function test_store_or_update_validates_required_fields(): void
    {
        $this->post(route('marks.storeOrUpdate'), [])
            ->assertSessionHasErrors(['academic_year_id', 'grade_id', 'subjects']);
    }
}
