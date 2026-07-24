<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Exam\ExamMark;
use App\Models\Exam\ExamSchedule;
use App\Models\Exam\ExamScheduleSubject;
use App\Models\Exam\ExamType;
use App\Models\Grade;
use App\Models\GradeSubjectMark;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExamMarkTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Grade $grade;
    private Section $section;
    private Subject $subject;
    private ExamType $examType;
    private ExamSchedule $schedule;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->year = AcademicYear::factory()->create();
        $this->grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $this->section = Section::factory()->create(['name' => 'A']);

        $typeId = DB::table('subject_types')->insertGetId(['name' => 'Theory', 'th_fm' => 100, 'th_pm' => 40]);
        $this->subject = Subject::create(['name' => 'English', 'code' => 'ENG', 'subject_types_id' => $typeId]);

        $this->examType = ExamType::create(['name' => 'First Terminal', 'code' => '1st_term', 'sort_order' => 1]);

        $this->schedule = ExamSchedule::create([
            'exam_type_id' => $this->examType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'is_published' => true,
        ]);

        $this->schedule->subjects()->create([
            'subject_id' => $this->subject->id,
            'exam_date' => '2081-01-05',
            'full_marks_th' => 100,
            'pass_marks_th' => 40,
            'full_marks_pr' => 50,
            'pass_marks_pr' => 20,
            'credit_hours' => 5,
        ]);

        $this->student = Student::create([
            'name' => 'Test Student',
            'student_code' => 'STU001',
            'registration_no' => 'REG-' . fake()->unique()->randomNumber(6),
        ]);

        StudentAcademicRecord::create([
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'roll_no' => 1,
            'status' => 'active',
        ]);
    }

    public function test_store_saves_marks(): void
    {
        $this->authUser(['create-exam-mark']);

        $this->post(route('exam.marks.store'), [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'marks' => [
                [
                    'subject_id' => $this->subject->id,
                    'marks_obtained_th' => 85,
                    'marks_obtained_pr' => 40,
                    'is_absent' => false,
                    'remarks' => '',
                ],
            ],
        ]);

        $this->assertDatabaseHas('exam_marks', [
            'student_id' => $this->student->id,
            'marks_obtained_th' => 85,
            'marks_obtained_pr' => 40,
        ]);
    }

    public function test_zero_marks_are_valid(): void
    {
        $this->authUser(['create-exam-mark']);

        $this->post(route('exam.marks.store'), [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'marks' => [
                [
                    'subject_id' => $this->subject->id,
                    'marks_obtained_th' => 0,
                    'marks_obtained_pr' => 0,
                    'is_absent' => false,
                    'remarks' => '',
                ],
            ],
        ]);

        $this->assertDatabaseHas('exam_marks', [
            'student_id' => $this->student->id,
            'marks_obtained_th' => 0,
            'marks_obtained_pr' => 0,
        ]);
    }

    public function test_marks_exceeding_full_marks_are_rejected(): void
    {
        $this->authUser(['create-exam-mark']);

        $response = $this->post(route('exam.marks.store'), [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'marks' => [
                [
                    'subject_id' => $this->subject->id,
                    'marks_obtained_th' => 150,
                    'marks_obtained_pr' => 40,
                    'is_absent' => false,
                    'remarks' => '',
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_practical_marks_exceeding_full_marks_are_rejected(): void
    {
        $this->authUser(['create-exam-mark']);

        $response = $this->post(route('exam.marks.store'), [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'marks' => [
                [
                    'subject_id' => $this->subject->id,
                    'marks_obtained_th' => 50,
                    'marks_obtained_pr' => 100,
                    'is_absent' => false,
                    'remarks' => '',
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_negative_marks_are_rejected(): void
    {
        $this->authUser(['create-exam-mark']);

        $response = $this->post(route('exam.marks.store'), [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'marks' => [
                [
                    'subject_id' => $this->subject->id,
                    'marks_obtained_th' => -5,
                    'marks_obtained_pr' => null,
                    'is_absent' => false,
                    'remarks' => '',
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
    }
}
