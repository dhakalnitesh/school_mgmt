<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentPreviousSchoolRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_previous_school_record_student_relationship(): void
    {
        $student = Student::create([
            'name' => 'Test Student',
            'student_code' => 'SCH-C1-001',
            'registration_no' => 'REG-C1-001',
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
        ]);

        $record = StudentPreviousSchoolRecord::create([
            'student_id' => $student->id,
            'previous_school' => 'Test School',
        ]);

        $this->assertInstanceOf(Student::class, $record->student);
        $this->assertEquals($student->id, $record->student->id);
    }

    public function test_store_generates_correct_student_code_format(): void
    {
        $this->authUser(['create-student']);

        $year = AcademicYear::factory()->create();
        $grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);

        $unique = uniqid();
        $this->post(route('students.store'), [
            'name' => 'Test Student',
            'username' => 'user_' . $unique,
            'email' => $unique . '@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'academic_year_id' => $year->id,
            'grade_id' => $grade->id,
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
            'dob_bs' => '2066-09-17',
        ])->assertSessionHas('success');

        $student = Student::whereHas('user', fn($q) => $q->where('email', $unique . '@example.com'))->first();
        $this->assertNotNull($student);

        $this->assertMatchesRegularExpression('/^SCH-' . now()->year . '-\d{4}$/', $student->student_code);
        $this->assertMatchesRegularExpression('/^SCH-' . now()->year . '-\d{5}$/', $student->registration_no);
    }

    public function test_update_only_modifies_target_academic_year_record(): void
    {
        $this->authUser(['create-student', 'edit-student']);

        $year1 = AcademicYear::factory()->create(['name' => '2080']);
        $year2 = AcademicYear::factory()->create(['name' => '2081']);
        $grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $user = User::factory()->create();

        $student = Student::create([
            'name' => 'Test',
            'user_id' => $user->id,
            'student_code' => 'SCH-H2-001',
            'registration_no' => 'REG-H2-001',
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
        ]);

        StudentAcademicRecord::create([
            'student_id' => $student->id,
            'academic_year_id' => $year1->id,
            'grade_id' => $grade->id,
            'roll_no' => '1',
            'status' => 'active',
        ]);
        StudentAcademicRecord::create([
            'student_id' => $student->id,
            'academic_year_id' => $year2->id,
            'grade_id' => $grade->id,
            'roll_no' => '2',
            'status' => 'active',
        ]);

        $this->put(route('students.update', $student->id), [
            'username' => $user->name,
            'email' => $user->email,
            'name' => 'Test',
            'academic_year_id' => $year1->id,
            'grade_id' => $grade->id,
            'roll_no' => '99',
            'status' => 'active',
        ])->assertSessionHas('success');

        $student->refresh();
        $records = $student->academicRecords;

        $year1Record = $records->firstWhere('academic_year_id', $year1->id);
        $year2Record = $records->firstWhere('academic_year_id', $year2->id);

        $this->assertEquals('99', $year1Record->roll_no);
        $this->assertEquals('2', $year2Record->roll_no);
    }
}
