<?php

namespace App\Http\Controllers;

use App\Http\Requests\Staff\EmployeeStoreRequest;
use App\Http\Requests\Staff\EmployeeUpdateRequest;
use App\Http\Requests\Staff\TeacherStoreRequest;
use App\Http\Requests\Staff\TeacherUpdateRequest;
use App\Models\District;
use App\Models\Municipal;
use App\Models\Province;
use App\Models\Staff\Staff;
use App\Models\Staff\StaffDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class StaffController extends Controller
{
    private function baseQuery()
    {
        return Staff::with([
            'province',
            'district',
            'municipal',
            'currentProvince',
            'currentDistrict',
            'currentMunicipal',
            'documents',
        ]);
    }

    private function resolveType(Request $request): string
    {
        if ($request->routeIs('teachers.*')) return 'teaching';
        if ($request->routeIs('employees.*')) return 'non_teaching';
        return $request->input('type', 'teaching');
    }

    public function index(Request $request)
    {
        $type = $this->resolveType($request);
        $query = $this->baseQuery()->where('type', $type);

        $query->when($request->search, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        });

        $query->when($request->position, function ($q, $position) {
            $q->where('position', $position);
        });

        $query->when($request->status, function ($q, $status) {
            $q->where('status', $status);
        });

        $query->when($request->employment_type, function ($q, $type) {
            $q->where('employment_type', $type);
        });

        $staff = $query
            ->latest()
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        $teacherPositions = [
            'Primary Teacher', 'Secondary Teacher', 'Senior Teacher',
            'Subject Teacher', 'Class Teacher', 'Head Teacher',
            'Assistant Teacher', 'English Teacher', 'Mathematics Teacher',
            'Science Teacher', 'Social Studies Teacher', 'Computer Teacher',
            'Nursery Teacher', 'Montessori Teacher',
        ];

        $employeePositions = [
            'Accountant', 'Librarian', 'IT Support', 'Lab Assistant',
            'Driver', 'Conductor', 'Security Guard', 'Cleaner',
            'Hostel Staff', 'Office Assistant', 'Receptionist',
            'Store Keeper', 'Office Clerk',
        ];

        $isTeaching = $type === 'teaching';
        $view = $isTeaching ? 'Staffs/Teachers/Index' : 'Staffs/Employees/Index';
        $propKey = $isTeaching ? 'teachers' : 'employees';

        return Inertia::render($view, [
            $propKey => $staff,
            'positions' => $isTeaching ? $teacherPositions : $employeePositions,
            'filters' => $request->only(['search', 'position', 'status', 'employment_type', 'per_page']),
        ]);
    }

    public function create(Request $request)
    {
        $type = $this->resolveType($request);
        $data = [
            'municipals' => Municipal::all(),
            'provinces' => Province::all(),
            'districts' => District::all(),
        ];

        return Inertia(
            $type === 'teaching' ? 'Staffs/Teachers/Create' : 'Staffs/Employees/Create',
            $data
        );
    }

    public function store(Request $request)
    {
        $type = $this->resolveType($request);

        $formRequest = $type === 'teaching'
            ? app(TeacherStoreRequest::class)
            : app(EmployeeStoreRequest::class);

        $formRequest->validateResolved();
        $data = $formRequest->validated();
        unset($data['passport_photo'], $data['citizenship_front_photo'], $data['citizenship_back_photo'],
            $data['police_verification_certificate'], $data['character_certificate'], $data['resume_cv'],
            $data['bank_document'], $data['secondary_marksheet'], $data['higher_secondary_marksheet'],
            $data['bachelor_certificate'], $data['master_certificate'], $data['teaching_license'],
            $data['experience_certificate'], $data['appointment_letter'], $data['contract_document'],
            $data['medical_certificate'], $data['training_certificate'], $data['driving_license'],
            $data['pan_card']);

        try {
            DB::transaction(function () use ($request, $type, $data) {
                $staff = Staff::create(array_merge($data, ['type' => $type]));

                 $prefix = $type === 'teaching' ? 'TCH' : 'EMP';
                $staff->update([
                    'employee_code' => $prefix . '-' . now()->year . '-' . str_pad($staff->id, 4, '0', STR_PAD_LEFT),
                ]);

                $documentFields = [
                    'passport_photo', 'citizenship_front_photo', 'citizenship_back_photo',
                    'police_verification_certificate', 'character_certificate', 'resume_cv',
                    'secondary_marksheet', 'higher_secondary_marksheet', 'bachelor_certificate',
                    'master_certificate', 'experience_certificate', 'bank_document',
                ];

                if ($type === 'teaching') {
                    $documentFields = array_merge($documentFields, ['teaching_license']);
                } else {
                    $documentFields = array_merge($documentFields, [
                        'appointment_letter', 'contract_document', 'medical_certificate',
                        'training_certificate', 'driving_license', 'pan_card',
                    ]);
                }

                $documents = ['staff_id' => $staff->id];
                foreach ($documentFields as $field) {
                    if ($request->hasFile($field)) {
                        $documents[$field] = $request->file($field)
                            ->store("staff/{$staff->id}", 'public');
                    }
                }

                StaffDocument::create($documents);
            });

            return redirect()->route($type === 'teaching' ? 'teachers.index' : 'employees.index')->with([
                'success' => 'Staff created successfully!',
                'refresh_index' => true,
            ]);
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $staff = $this->baseQuery()->findOrFail($id);

        $isTeaching = $staff->type === 'teaching';
        $view = $isTeaching ? 'Staffs/Teachers/Show' : 'Staffs/Employees/Show';
        $propKey = $isTeaching ? 'teacher' : 'employee';

        return Inertia::render($view, [$propKey => $staff]);
    }

    public function edit(Request $request, $id)
    {
        $staff = $this->baseQuery()->findOrFail($id);

        $data = [
            'provinces' => Province::all(),
            'districts' => District::all(),
            'municipals' => Municipal::all(),
        ];

        if ($staff->type === 'teaching') {
            $data['teacher'] = $staff;
            $data['positions'] = [
                'Primary Teacher', 'Secondary Teacher', 'Senior Teacher',
                'Subject Teacher', 'Class Teacher', 'Head Teacher',
                'Assistant Teacher', 'English Teacher', 'Mathematics Teacher',
                'Science Teacher', 'Social Studies Teacher', 'Computer Teacher',
                'Nursery Teacher', 'Montessori Teacher',
            ];
            return Inertia::render('Staffs/Teachers/Edit', $data);
        }

        $data['employee'] = $staff;
        $data['positions'] = [
            'Accountant', 'Librarian', 'IT Support', 'Lab Assistant',
            'Driver', 'Conductor', 'Security Guard', 'Cleaner',
            'Hostel Staff', 'Office Assistant', 'Receptionist',
            'Store Keeper', 'Office Clerk',
        ];
        return Inertia::render('Staffs/Employees/Edit', $data);
    }

    public function update(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);
        $type = $staff->type;

        $formRequest = $type === 'teaching'
            ? app(TeacherUpdateRequest::class)
            : app(EmployeeUpdateRequest::class);

        $formRequest->validateResolved();
        $data = $formRequest->validated();
        unset($data['passport_photo'], $data['citizenship_front_photo'], $data['citizenship_back_photo'],
            $data['police_verification_certificate'], $data['character_certificate'], $data['resume_cv'],
            $data['bank_document'], $data['secondary_marksheet'], $data['higher_secondary_marksheet'],
            $data['bachelor_certificate'], $data['master_certificate'], $data['teaching_license'],
            $data['experience_certificate'], $data['appointment_letter'], $data['contract_document'],
            $data['medical_certificate'], $data['training_certificate'], $data['driving_license'],
            $data['pan_card']);

        try {
            DB::transaction(function () use ($request, $staff, $type, $data) {
                $staff->update($data);

                $documentFields = [
                    'passport_photo', 'citizenship_front_photo', 'citizenship_back_photo',
                    'police_verification_certificate', 'character_certificate', 'resume_cv',
                    'secondary_marksheet', 'higher_secondary_marksheet', 'bachelor_certificate',
                    'master_certificate', 'experience_certificate', 'bank_document',
                ];

                if ($type === 'teaching') {
                    $documentFields = array_merge($documentFields, ['teaching_license']);
                } else {
                    $documentFields = array_merge($documentFields, [
                        'appointment_letter', 'contract_document', 'medical_certificate',
                        'training_certificate', 'driving_license', 'pan_card',
                    ]);
                }

                $staffDocument = StaffDocument::firstOrCreate(['staff_id' => $staff->id]);
                $documents = [];

                foreach ($documentFields as $field) {
                    if ($request->hasFile($field)) {
                        if ($staffDocument->$field && Storage::disk('public')->exists($staffDocument->$field)) {
                            Storage::disk('public')->delete($staffDocument->$field);
                        }
                        $documents[$field] = $request->file($field)
                            ->store("staff/{$staff->id}", 'public');
                    }
                }

                if ($request->removed_docs) {
                    foreach ((array) $request->removed_docs as $field) {
                        if ($staffDocument->$field && Storage::disk('public')->exists($staffDocument->$field)) {
                            Storage::disk('public')->delete($staffDocument->$field);
                        }
                        $documents[$field] = null;
                    }
                }

                if (!empty($documents)) {
                    $staffDocument->update($documents);
                }
            });

            return redirect()->route($type === 'teaching' ? 'teachers.index' : 'employees.index')->with([
                'success' => 'Staff updated successfully!',
                'refresh_index' => true,
            ]);
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $staff = Staff::findOrFail($id);
        $staff->delete();

        return back()->with('success', 'Staff deleted successfully.');
    }
}
