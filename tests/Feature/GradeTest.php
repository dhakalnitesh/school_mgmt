<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradeSubjectMark;
use App\Models\Section;
use App\Models\Subject;
use App\Models\SubjectType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Section $section;
    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-grade', 'create-grade', 'edit-grade', 'delete-grade']);

        $this->year = AcademicYear::factory()->create(['name' => '2081/2082']);
        $this->section = Section::factory()->create(['name' => 'A']);

        $typeId = DB::table('subject_types')->insertGetId(['name' => 'Theory', 'th_fm' => 100, 'th_pm' => 40]);
        $this->subject = Subject::create(['name' => 'English', 'code' => 'ENG', 'subject_types_id' => $typeId]);
    }

    public function test_index_returns_ok(): void
    {
        $this->get(route('grades.index'))->assertOk();
    }

    public function test_store_creates_grade(): void
    {
        $this->post(route('grades.store'), [
            'name' => 'Class 1',
            'code' => 'GRADE_1',
            'academic_year_ids' => [$this->year->id],
            'section_ids' => [$this->section->id],
            'subject_ids' => [$this->subject->id],
        ]);

        $this->assertDatabaseHas('grades', ['name' => 'Class 1']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('grades.store'), [])
            ->assertSessionHasErrors(['name', 'academic_year_ids']);
    }

    public function test_store_auto_creates_section_a_when_none_provided(): void
    {
        $this->post(route('grades.store'), [
            'name' => 'Class 1',
            'code' => 'GRADE_1',
            'academic_year_ids' => [$this->year->id],
        ]);

        $grade = Grade::where('name', 'Class 1')->first();
        $this->assertNotNull($grade);
        $this->assertGreaterThan(0, $grade->sections()->count());
    }

    public function test_store_auto_creates_grade_subject_marks(): void
    {
        $this->post(route('grades.store'), [
            'name' => 'Class 1',
            'code' => 'GRADE_1',
            'academic_year_ids' => [$this->year->id],
            'section_ids' => [$this->section->id],
            'subject_ids' => [$this->subject->id],
        ]);

        $grade = Grade::where('name', 'Class 1')->first();
        $marksCount = GradeSubjectMark::where('grade_id', $grade->id)->count();
        $this->assertEquals(1, $marksCount);
    }

    public function test_update_modifies_grade(): void
    {
        $grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);

        $this->put(route('grades.update', $grade->id), [
            'name' => 'Class One Updated',
            'code' => 'GRADE_1',
            'academic_year_ids' => [$this->year->id],
            'section_ids' => [$this->section->id],
            'subject_ids' => [$this->subject->id],
        ]);

        $grade->refresh();
        $this->assertEquals('Class One Updated', $grade->name);
    }

    public function test_destroy_deletes_grade(): void
    {
        $grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $this->delete(route('grades.destroy', $grade->id));
        $this->assertNull(Grade::find($grade->id));
    }
}
