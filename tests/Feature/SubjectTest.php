<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubjectTest extends TestCase
{
    use RefreshDatabase;

    private Grade $grade;
    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-subject', 'create-subject', 'edit-subject', 'delete-subject']);

        $this->year = AcademicYear::factory()->create(['name' => '2081/2082']);
        $this->grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);

        DB::table('subject_types')->insert(['name' => 'Theory', 'th_fm' => 100, 'th_pm' => 40]);
        DB::table('subject_types')->insert(['name' => 'Practical', 'th_fm' => 50, 'th_pm' => 20, 'pr_fm' => 25, 'pr_pm' => 10]);
    }

    public function test_index_returns_ok(): void
    {
        $this->get(route('subjects.index'))->assertOk();
    }

    public function test_store_creates_subjects_batch(): void
    {
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Mathematics', 'code' => 'MATH', 'subject_types_id' => 1, 'sort_order' => 1],
                ['name' => 'Science', 'code' => 'SCI', 'subject_types_id' => 1, 'sort_order' => 2],
            ],
        ]);

        $this->assertDatabaseHas('subjects', ['name' => 'Mathematics']);
        $this->assertDatabaseHas('subjects', ['name' => 'Science']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('subjects.store'), [])
            ->assertSessionHasErrors(['grade_id', 'subjects']);
    }

    public function test_store_rejects_duplicate_codes_in_batch(): void
    {
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Math', 'code' => 'MATH'],
                ['name' => 'Mathematics', 'code' => 'MATH'],
            ],
        ])->assertSessionHasErrors('subjects');
    }

    public function test_store_rejects_existing_codes(): void
    {
        Subject::create(['name' => 'Existing', 'code' => 'EXIST']);

        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'New', 'code' => 'EXIST'],
            ],
        ])->assertSessionHasErrors('subjects');
    }

    public function test_store_sort_order_per_grade(): void
    {
        $grade2 = Grade::create(['name' => 'Class 2', 'code' => 'GRADE_2']);

        // Create Math in Grade 1 with sort_order=1
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Mathematics', 'code' => 'MATH', 'subject_types_id' => 1, 'sort_order' => 1],
            ],
        ]);

        $this->assertDatabaseHas('grade_subjects', [
            'grade_id' => $this->grade->id,
            'sort_order' => 1,
        ]);

        // Creating Science in Grade 2 with sort_order=1 should NOT conflict
        $this->post(route('subjects.store'), [
            'grade_id' => $grade2->id,
            'subjects' => [
                ['name' => 'Science', 'code' => 'SCI', 'subject_types_id' => 1, 'sort_order' => 1],
            ],
        ]);

        $this->assertDatabaseHas('grade_subjects', [
            'grade_id' => $grade2->id,
            'sort_order' => 1,
        ]);
    }

    public function test_update_modifies_subject(): void
    {
        $subject = Subject::create(['name' => 'Old Name', 'code' => 'OLD']);
        $this->put(route('subjects.update', $subject->id), [
            'name' => 'New Name',
            'code' => 'NEW',
        ]);

        $subject->refresh();
        $this->assertEquals('New Name', $subject->name);
    }

    public function test_update_validates_unique_name(): void
    {
        Subject::create(['name' => 'Existing', 'code' => 'EX']);
        $subject = Subject::create(['name' => 'Test', 'code' => 'TS']);

        $this->put(route('subjects.update', $subject->id), [
            'name' => 'Existing',
            'code' => 'TS',
        ])->assertSessionHasErrors('name');
    }

    public function test_update_grade_ids_scopes_marks_to_grade_years(): void
    {
        $year2 = AcademicYear::factory()->create(['name' => '2082/2083']);
        $grade2 = Grade::create(['name' => 'Class 2']);
        $grade2->academicYears()->attach($this->year->id);  // Only year1, NOT year2

        $subject = Subject::create(['name' => 'Math', 'code' => 'MATH']);

        $this->put(route('subjects.update', $subject->id), [
            'name' => 'Math',
            'code' => 'MATH',
            'grade_ids' => [$grade2->id],
        ]);

        $marks = \App\Models\GradeSubjectMark::where('subject_id', $subject->id)->get();

        // Should create marks for year1 (grade2's only year), NOT year2
        $this->assertCount(1, $marks);
        $this->assertEquals($this->year->id, $marks[0]->academic_year_id);
    }

    public function test_subject_type_mark_columns_are_integers(): void
    {
        $type = \App\Models\SubjectType::find(1);
        $this->assertIsInt($type->th_fm);
        $this->assertIsInt($type->th_pm);
        if ($type->pr_fm !== null) {
            $this->assertIsInt($type->pr_fm);
        }
        if ($type->pr_pm !== null) {
            $this->assertIsInt($type->pr_pm);
        }
    }

    public function test_store_rejects_duplicate_subject_in_grade(): void
    {
        // Create Math in grade first
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Mathematics', 'code' => 'MATH', 'subject_types_id' => 1, 'sort_order' => 1],
            ],
        ]);

        // Try creating Math again in same grade
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Mathematics', 'code' => 'MATH2', 'subject_types_id' => 1, 'sort_order' => 2],
            ],
        ])->assertSessionHasErrors('subjects');
    }

    public function test_store_rejects_duplicate_sort_order(): void
    {
        // Create Math with sort_order=1
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Mathematics', 'code' => 'MATH', 'subject_types_id' => 1, 'sort_order' => 1],
            ],
        ]);

        // Try creating Science with sort_order=1 (conflict)
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Science', 'code' => 'SCI', 'subject_types_id' => 1, 'sort_order' => 1],
            ],
        ])->assertSessionHasErrors('subjects');
    }

    public function test_store_auto_increments_sort_order(): void
    {
        // Create one subject without sort_order
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Mathematics', 'code' => 'MATH', 'subject_types_id' => 1],
            ],
        ]);

        $gs = \App\Models\GradeSubject::where('grade_id', $this->grade->id)->first();
        $this->assertNotNull($gs->sort_order);
        $this->assertEquals(1, $gs->sort_order);

        // Create another without sort_order
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Science', 'code' => 'SCI', 'subject_types_id' => 1],
            ],
        ]);

        $gs2 = \App\Models\GradeSubject::where('grade_id', $this->grade->id)
            ->where('subject_id', '!=', $gs->subject_id)
            ->first();
        $this->assertEquals(2, $gs2->sort_order);
    }

    public function test_index_passes_max_sort_order_by_grade(): void
    {
        $grade2 = Grade::create(['name' => 'Class 2', 'code' => 'GRADE_2']);

        // Create Math (sort_order=3) in grade1, Science (sort_order=5) in grade1, English (sort_order=2) in grade2
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Mathematics', 'code' => 'MATH', 'subject_types_id' => 1, 'sort_order' => 3],
            ],
        ]);
        $this->post(route('subjects.store'), [
            'grade_id' => $this->grade->id,
            'subjects' => [
                ['name' => 'Science', 'code' => 'SCI', 'subject_types_id' => 1, 'sort_order' => 5],
            ],
        ]);
        $this->post(route('subjects.store'), [
            'grade_id' => $grade2->id,
            'subjects' => [
                ['name' => 'English', 'code' => 'ENG', 'subject_types_id' => 1, 'sort_order' => 2],
            ],
        ]);

        $response = $this->get(route('subjects.index'));
        $response->assertInertia(fn ($page) => $page
            ->has('maxSortOrderByGrade')
            ->where('maxSortOrderByGrade.' . $this->grade->id, 5)
            ->where('maxSortOrderByGrade.' . $grade2->id, 2)
        );
    }

    public function test_destroy_deletes_subject(): void
    {
        $subject = Subject::create(['name' => 'Test', 'code' => 'TS']);
        $this->delete(route('subjects.destroy', $subject->id));
        $this->assertNull(Subject::find($subject->id));
    }
}
