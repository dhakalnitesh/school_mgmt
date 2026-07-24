<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentAdmissionStoreRequest;
use App\Http\Requests\StudentAdmissionUpdateRequest;
use App\Models\AcademicYear;
use App\Models\District;
use App\Models\Fee\FeeService;
use App\Models\Fee\StudentServiceEnrollment;
use App\Models\Grade;
use App\Models\Municipal;
use App\Models\Province;
use App\Models\Section;
use App\Models\StdParentDetail;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentCategory;
use App\Models\StudentPreviousSchoolRecord;
use App\Models\StudentType;
use App\Models\Transportation\TransportAssignment;
use App\Models\Transportation\Transportation;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use App\Models\User;
use App\Services\Billing\OptionalServiceBillingService;
use App\Services\FeeAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class StudentController extends Controller
{

    public function index(Request $request)
    {
        $students = Student::query()

            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($q2) use ($request) {
                    $q2->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('student_code', 'like', '%' . $request->search . '%')
                        ->orWhere('registration_no', 'like', '%' . $request->search . '%');
                });
            })

            ->when($request->academic_year_id, function ($q) use ($request) {
                $q->whereHas('academicRecords', function ($q2) use ($request) {
                    $q2->where('academic_year_id', $request->academic_year_id);
                });
            })

            ->when($request->grade_id, function ($q) use ($request) {
                $q->whereHas('academicRecords', function ($q2) use ($request) {
                    $q2->where('grade_id', $request->grade_id);
                });
            })


            ->with(['academicRecords' => ['grade', 'section']])
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return Inertia::render('Students/Index', [
            'students' => $students,
            'filters' => $request->only([
                'search',
                'academic_year_id',
                'grade_id',
                'per_page'
            ]),
            'academicYears' => AcademicYear::all(['id', 'name']),
            'grades' => Grade::all(['id', 'name']),
        ]);
    }

    public function show($id)
    {
        $student = Student::with([
            'user',
            'province',
            'district',
            'municipal',
            'currentProvince',
            'currentDistrict',
            'currentMunicipal',
            'academicRecords.academicYear',
            'academicRecords.grade',
            'academicRecords.section',
            'parentDetail',
            'studentServiceEnrollments' => function ($q) {
                $q->with(['transportAssignment.route', 'transportAssignment.station', 'feeService'])
                    ->where('status', 'active');
            },
            'previousSchool',
            'studentType',
            'studentCategory',
        ])->findOrFail($id);

        return Inertia::render('Students/Show', [
            'student' => $student,
        ]);
    }

    public function create()
    {
        return Inertia::render('Students/Create', [
            'studentCode' => null,
            'registrationNo' => null,
            'grades' => Grade::with('sections')->get(),
            'sections' => Section::all(),
            'academicYears' => AcademicYear::with('grade.sections')->get(),
            'transportRoutes' => TransportRoute::with('station')->get(),
            'transportStations' => TransportStation::with('route')->get(),
            'provinces' => Province::all(),
            'districts' => District::all(),
            'municipals' => Municipal::all(),
            'studentTypes' => StudentType::where('is_active', true)->get(),
            'studentCategories' => StudentCategory::where('is_active', true)->get(),
        ]);
    }

    public function edit($id)
    {
        $student = Student::with([
            'parentDetail',
            'academicRecords',
            'user',
            'previousSchool',
            'studentType',
            'studentCategory',
        ])->findOrFail($id);

        return Inertia::render('Students/Edit', [
            'student' => $student,
            'municipals' => Municipal::all(),
            'provinces' => Province::all(),
            'districts' => District::all(),
            'grades' => Grade::with('sections')->get(),
            'sections' => Section::all(),
            'academicYears' => AcademicYear::with('grade.sections')->get(),
            'studentTypes' => StudentType::where('is_active', true)->get(),
            'studentCategories' => StudentCategory::where('is_active', true)->get(),
        ]);
    }

    public function store(StudentAdmissionStoreRequest $request)
    {
        // dd($request->all());
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data, $request) {

                $user = User::create([
                    'name' => $data['username'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                ]);

                $student = Student::create([
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'student_code' => 'TEMP',
                    'registration_no' => 'TEMP',
                    'gender' => $data['gender'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'dob_bs' => $data['dob_bs'] ?? null,
                    'emis_id' => $data['emis_id'] ?? null,
                    'province_id' => $data['province_id'] ?? null,
                    'district_id' => $data['district_id'] ?? null,
                    'municipal_id' => $data['municipal_id'] ?? null,
                    'ward' => $data['ward'] ?? null,
                    'tole' => $data['tole'] ?? null,
                    'cu_province_id' => $data['cu_province_id'] ?? null,
                    'cu_district_id' => $data['cu_district_id'] ?? null,
                    'cu_municipal_id' => $data['cu_municipal_id'] ?? null,
                    'cu_ward' => $data['cu_ward'] ?? null,
                    'cu_tole' => $data['cu_tole'] ?? null,
                    'student_type_id' => $data['student_type_id'] ?? null,
                    'student_category_id' => $data['student_category_id'] ?? null,
                ]);

                $student->update([
                    'student_code' => 'SCH-' . now()->year . '-' . str_pad($student->id, 4, '0', STR_PAD_LEFT),
                    'registration_no' => 'SCH-' . now()->year . '-' . str_pad($student->id, 5, '0', STR_PAD_LEFT),
                ]);

                StdParentDetail::create([
                    'student_id' => $student->id,
                    'father_name' => $data['father_name'] ?? null,
                    'father_number' => $data['father_number'] ?? null,
                    'father_occupation' => $data['father_occupation'] ?? null,
                    'mother_name' => $data['mother_name'] ?? null,
                    'mother_number' => $data['mother_number'] ?? null,
                    'mother_occupation' => $data['mother_occupation'] ?? null,
                    'guardian_name' => $data['guardian_name'] ?? null,
                    'guardian_contact_number' => $data['guardian_contact_number'] ?? null,
                    'guardian_occupation' => $data['guardian_occupation'] ?? null,
                    'parent_email' => $data['parent_email'] ?? null,
                ]);

                // Academic Record
                StudentAcademicRecord::create([
                    'student_id' => $student->id,
                    'academic_year_id' => $data['academic_year_id'],
                    'grade_id' => $data['grade_id'],
                    'section_id' => $data['section_id'] ?? null,
                    'roll_no' => $data['roll_no'] ?? null,
                    'admission_date' => $data['admission_date'] ?? null,
                    'status' => $data['status'] ?? 'active',
                    'remarks' => $data['remarks'] ?? null,
                ]);

                // File uploads
                if ($request->hasFile('photo')) {
                    $student->update(['photo' => $request->file('photo')->store('student-photos', 'public')]);
                }
                if ($request->hasFile('document')) {
                    $student->update(['document' => $request->file('document')->store('student-documents', 'public')]);
                }
                if ($request->hasFile('citizenship_birth_certificate')) {
                    $student->update(['citizenship_birth_certificate' => $request->file('citizenship_birth_certificate')->store('student-documents', 'public')]);
                }

                // Transportation — create StudentServiceEnrollment + TransportAssignment
                if (!empty($data['has_transport']) && !empty($data['route_id']) && !empty($data['station_id'])) {
                    $station = TransportStation::with('feePlan')->find($data['station_id']);
                    $feePlan = $station?->feePlan;
                    if ($feePlan) {
                        $enrollment = StudentServiceEnrollment::create([
                            'student_id' => $student->id,
                            'academic_year_id' => $data['academic_year_id'],
                            'fee_service_id' => FeeService::where('code', 'TRANSPORT')->value('id'),
                            'fee_plan_id' => $feePlan->id,
                            'enrolled_amount' => $feePlan->amount,
                            'effective_from_bs' => $data['effective_from_bs'],
                            'effective_to_bs' => $data['effective_to_bs'] ?? $this->resolveEffectiveToBs($data['effective_from_bs']),
                            'status' => 'active',
                        ]);
                        TransportAssignment::create([
                            'student_service_enrollment_id' => $enrollment->id,
                            'route_id' => $data['route_id'],
                            'station_id' => $data['station_id'],
                            'pick_up_time' => $data['pick_up_time'] ?? $station->pickup_time,
                            'drop_time' => $data['drop_time'] ?? $station->drop_time,
                        ]);
                    }
                }

                // Previous School
                if (!empty($data['has_previous_school'])) {
                    $prevSchool = StudentPreviousSchoolRecord::create([
                        'student_id' => $student->id,
                        'previous_school' => $data['previous_school'] ?? null,
                        'last_class' => $data['last_class'] ?? null,
                        'gpa' => $data['gpa'] ?? null,
                        'school_address' => $data['school_address'] ?? null,
                    ]);
                    if ($request->hasFile('gradesheet')) {
                        $prevSchool->update(['gradesheet' => $request->file('gradesheet')->store('student-documents', 'public')]);
                    }
                    if ($request->hasFile('transfer_certificate')) {
                        $prevSchool->update(['transfer_certificate' => $request->file('transfer_certificate')->store('student-documents', 'public')]);
                    }
                }

                // Auto-create fee assignments
                app(FeeAssignmentService::class)->generateForStudent(
                    $student,
                    $data['academic_year_id'],
                    $data['grade_id']
                );

                // Auto-create optional service fee due items (transport, ECA, etc.)
                $academicYear = AcademicYear::find($data['academic_year_id']);
                if ($academicYear) {
                    $bsMonths = $this->getBsMonths($academicYear->start_miti, $academicYear->end_miti);
                    app(OptionalServiceBillingService::class)->generateForStudent(
                        $student->id, $academicYear->id, $bsMonths
                    );
                }

            });

            $message = 'Student admitted successfully.';

            return redirect()
                ->route('students.index')
                ->with('success', $message);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'error' => 'Admission failed: ' . $e->getMessage()
            ]);
        }
    }

    public function destroy($id)
    {
        $student = Student::findOrFail($id);

        DB::transaction(function () use ($student) {
            $student->parentDetail()?->delete();
            $student->academicRecords()?->delete();
            $student->transport()?->delete();
            $student->previousSchool()?->delete();
            $student->user()?->delete();
            $student->delete();
        });

        return back()->with('success', 'Student deleted successfully.');
    }

    public function update(StudentAdmissionUpdateRequest $request, $id)
    {
        $student = Student::findOrFail($id);
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data, $student, $request) {

                $student->user()->update([
                    'name' => $data['username'],
                    'email' => $data['email'],
                ]);

                $student->update([
                    'name' => $data['name'],
                    'gender' => $data['gender'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'dob_bs' => $data['dob_bs'] ?? null,
                    'emis_id' => $data['emis_id'] ?? null,
                    'province_id' => $data['province_id'] ?? null,
                    'district_id' => $data['district_id'] ?? null,
                    'municipal_id' => $data['municipal_id'] ?? null,
                    'cu_province_id' => $data['cu_province_id'] ?? null,
                    'cu_district_id' => $data['cu_district_id'] ?? null,
                    'cu_municipal_id' => $data['cu_municipal_id'] ?? null,
                    'ward' => $data['ward'] ?? null,
                    'tole' => $data['tole'] ?? null,
                    'student_type_id' => $data['student_type_id'] ?? null,
                    'student_category_id' => $data['student_category_id'] ?? null,
                ]);

                // File uploads (only update if new file uploaded)
                if ($request->hasFile('photo')) {
                    $student->update(['photo' => $request->file('photo')->store('student-photos', 'public')]);
                }
                if ($request->hasFile('document')) {
                    $student->update(['document' => $request->file('document')->store('student-documents', 'public')]);
                }
                if ($request->hasFile('citizenship_birth_certificate')) {
                    $student->update(['citizenship_birth_certificate' => $request->file('citizenship_birth_certificate')->store('student-documents', 'public')]);
                }

                $student->parentDetail()->updateOrCreate(
                    ['student_id' => $student->id],
                    [
                        'father_name' => $data['father_name'] ?? null,
                        'father_number' => $data['father_number'] ?? null,
                        'father_occupation' => $data['father_occupation'] ?? null,
                        'mother_name' => $data['mother_name'] ?? null,
                        'mother_number' => $data['mother_number'] ?? null,
                        'mother_occupation' => $data['mother_occupation'] ?? null,
                        'guardian_name' => $data['guardian_name'] ?? null,
                        'guardian_contact_number' => $data['guardian_contact_number'] ?? null,
                        'guardian_occupation' => $data['guardian_occupation'] ?? null,
                        'parent_email' => $data['parent_email'] ?? null,
                    ]
                );

                $academicRecord = $student->academicRecords()
                    ->where('academic_year_id', $data['academic_year_id'])
                    ->first();
                if ($academicRecord) {
                    $academicRecord->update([
                        'academic_year_id' => $data['academic_year_id'],
                        'grade_id' => $data['grade_id'],
                        'section_id' => $data['section_id'] ?? null,
                        'roll_no' => $data['roll_no'] ?? null,
                        'admission_date' => $data['admission_date'] ?? null,
                        'status' => $data['status'] ?? 'active',
                        'remarks' => $data['remarks'] ?? null,
                    ]);
                } else {
                    $student->academicRecords()->create([
                        'academic_year_id' => $data['academic_year_id'],
                        'grade_id' => $data['grade_id'],
                        'section_id' => $data['section_id'] ?? null,
                        'roll_no' => $data['roll_no'] ?? null,
                        'admission_date' => $data['admission_date'] ?? null,
                        'status' => $data['status'] ?? 'active',
                        'remarks' => $data['remarks'] ?? null,
                    ]);
                }

                // Auto-create fee assignments for any missing fee types
                app(FeeAssignmentService::class)->generateForStudent(
                    $student,
                    $data['academic_year_id'],
                    $data['grade_id']
                );

                // Previous School
                if (!empty($data['has_previous_school'])) {
                    $prevSchool = $student->previousSchool()->updateOrCreate(
                        ['student_id' => $student->id],
                        [
                            'previous_school' => $data['previous_school'] ?? null,
                            'last_class' => $data['last_class'] ?? null,
                            'gpa' => $data['gpa'] ?? null,
                            'school_address' => $data['school_address'] ?? null,
                        ]
                    );
                    if ($request->hasFile('gradesheet')) {
                        $prevSchool->update(['gradesheet' => $request->file('gradesheet')->store('student-documents', 'public')]);
                    }
                    if ($request->hasFile('transfer_certificate')) {
                        $prevSchool->update(['transfer_certificate' => $request->file('transfer_certificate')->store('student-documents', 'public')]);
                    }
                } else {
                    $student->previousSchool()->delete();
                }
            });

            return redirect()
                ->route('students.index')
                ->with('success', 'Student updated successfully.');
        } catch (\Throwable $e) {
            return back()->withErrors([
                'error' => 'Update failed: ' . $e->getMessage()
            ]);
        }
    }

    private function resolveEffectiveToBs(string $effectiveFromBs): string
    {
        $parts = explode('-', $effectiveFromBs);
        $year = (int) ($parts[0] ?? 0);
        $month = (int) ($parts[1] ?? 0);

        if ($month <= 3) return sprintf('%d-03', $year);
        if ($month <= 6) return sprintf('%d-06', $year);
        if ($month <= 9) return sprintf('%d-09', $year);
        return sprintf('%d-12', $year);
    }

    private function getBsMonths(string $fromMiti, string $toMiti): array
    {
        $fromParts = explode('-', $fromMiti);
        $toParts = explode('-', $toMiti);

        $fromYear = (int) ($fromParts[0] ?? 0);
        $fromMonth = (int) ($fromParts[1] ?? 0);
        $toYear = (int) ($toParts[0] ?? 0);
        $toMonth = (int) ($toParts[1] ?? 0);

        $months = [];
        $y = $fromYear;
        $m = $fromMonth;

        while ($y < $toYear || ($y === $toYear && $m <= $toMonth)) {
            $months[] = ['year' => $y, 'month' => $m];
            $m++;
            if ($m > 12) {
                $m = 1;
                $y++;
            }
        }

        return $months;
    }
}
