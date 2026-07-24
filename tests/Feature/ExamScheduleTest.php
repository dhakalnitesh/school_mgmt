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

class ExamScheduleTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Grade $grade;
    private Subject $subject;
    private ExamType $examType;
    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->year = AcademicYear::factory()->create();
        $this->grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $this->section = Section::factory()->create(['name' => 'A']);

        $typeId = DB::table('subject_types')->insertGetId(['name' => 'Theory', 'th_fm' => 100, 'th_pm' => 40]);
        $this->subject = Subject::create(['name' => 'English', 'code' => 'ENG', 'subject_types_id' => $typeId]);

        $this->examType = ExamType::create(['name' => 'First Terminal', 'code' => '1st_term', 'sort_order' => 1]);
    }

    public function test_store_creates_schedule(): void
    {
        $this->authUser(['create-exam-schedule']);

        $this->post(route('exam.schedules.store'), [
            'exam_type_id' => $this->examType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'subjects' => [
                [
                    'subject_id' => $this->subject->id,
                    'full_marks_th' => 100,
                    'pass_marks_th' => 40,
                    'full_marks_pr' => null,
                    'pass_marks_pr' => null,
                    'exam_date' => '2081-01-05',
                ],
            ],
        ]);

        $this->assertDatabaseHas('exam_schedules', [
            'exam_type_id' => $this->examType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->authUser(['create-exam-schedule']);

        $this->post(route('exam.schedules.store'), [])
            ->assertSessionHasErrors(['exam_type_id', 'grade_id', 'academic_year_id', 'subjects']);
    }

    public function test_cannot_edit_schedule_with_existing_marks(): void
    {
        $user = $this->authUser(['edit-exam-schedule', 'create-exam-mark']);
        $schedule = $this->createSchedule();
        $this->createStudentWithMarks($schedule);

        $response = $this->put(route('exam.schedules.update', $schedule->id), [
            'exam_type_id' => $this->examType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'subjects' => [
                [
                    'subject_id' => $this->subject->id,
                    'full_marks_th' => 100,
                    'pass_marks_th' => 40,
                    'full_marks_pr' => null,
                    'pass_marks_pr' => null,
                    'exam_date' => '2081-01-05',
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_cannot_upsert_schedule_with_existing_marks_via_store(): void
    {
        $user = $this->authUser(['create-exam-schedule', 'create-exam-mark']);
        $schedule = $this->createSchedule();
        $this->createStudentWithMarks($schedule);

        $response = $this->post(route('exam.schedules.store'), [
            'exam_type_id' => $this->examType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'subjects' => [
                [
                    'subject_id' => $this->subject->id,
                    'full_marks_th' => 100,
                    'pass_marks_th' => 40,
                    'full_marks_pr' => null,
                    'pass_marks_pr' => null,
                    'exam_date' => '2081-01-05',
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_can_edit_schedule_without_marks(): void
    {
        $user = $this->authUser(['edit-exam-schedule']);
        $schedule = $this->createSchedule();

        $response = $this->put(route('exam.schedules.update', $schedule->id), [
            'exam_type_id' => $this->examType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'subjects' => [
                [
                    'subject_id' => $this->subject->id,
                    'full_marks_th' => 100,
                    'pass_marks_th' => 40,
                    'full_marks_pr' => null,
                    'pass_marks_pr' => null,
                    'exam_date' => '2081-01-05',
                ],
            ],
        ]);

        $response->assertRedirect(route('exam.schedules.index'));
        $response->assertSessionHas('success');
    }

    public function test_toggle_publish_blocked_when_marks_exist(): void
    {
        $user = $this->authUser(['edit-exam-schedule', 'create-exam-mark']);
        $schedule = $this->createSchedule(['is_published' => true]);
        $this->createStudentWithMarks($schedule);

        $response = $this->post(route('exam.schedules.toggle-publish', $schedule->id));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_index_shows_can_edit_flag(): void
    {
        $this->authUser(['view-exam-schedule', 'create-exam-mark']);
        $schedule = $this->createSchedule();
        $this->createStudentWithMarks($schedule);

        $this->get(route('exam.schedules.index'))
            ->assertOk()
            ->assertInertia(fn($page) => $page
                ->component('Exams/Schedules/Index')
                ->has('schedules.data', 1)
                ->where('schedules.data.0.marks_exists', true)
            );
    }

    private function createSchedule(array $overrides = []): ExamSchedule
    {
        $schedule = ExamSchedule::create(array_merge([
            'exam_type_id' => $this->examType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'start_date' => '2081-01-01',
            'end_date' => '2081-01-10',
            'created_by' => auth()->id(),
        ], $overrides));

        $schedule->subjects()->create([
            'subject_id' => $this->subject->id,
            'exam_date' => '2081-01-05',
            'full_marks_th' => 100,
            'pass_marks_th' => 40,
            'full_marks_pr' => null,
            'pass_marks_pr' => null,
            'credit_hours' => 5,
        ]);

        return $schedule;
    }

    private function createStudentWithMarks(ExamSchedule $schedule): void
    {
        $student = Student::create([
            'name' => 'Test Student',
            'student_code' => 'STU001',
            'registration_no' => 'REG-' . fake()->unique()->randomNumber(6),
        ]);

        StudentAcademicRecord::create([
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade->id,
            'section_id' => $this->section->id,
            'roll_no' => 1,
            'status' => 'active',
        ]);

        $scheduleSubject = $schedule->subjects()->first();

        ExamMark::create([
            'exam_schedule_subject_id' => $scheduleSubject->id,
            'student_id' => $student->id,
            'marks_obtained_th' => 85,
        ]);
    }
}
