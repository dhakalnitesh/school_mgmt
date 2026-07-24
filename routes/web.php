<?php

use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\ClassTeacherAssignmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\GradeSubjectMarkController;
use App\Http\Controllers\StudentCategoryController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentTypeController;
use App\Http\Controllers\TeacherSubjectAssignmentController;
use App\Http\Controllers\TransportationStationController;
use App\Http\Controllers\TransportRouteController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Dashboard\DashboardController;

use App\Http\Controllers\Fee\FeePlanController;
use App\Http\Controllers\Fee\FeeServiceController;
use App\Http\Controllers\Fee\FeeTypeController;
use App\Http\Controllers\Fee\FeeStructureController;
use App\Http\Controllers\Fee\FeeDiscountController;
use App\Http\Controllers\Fee\FeeAssignmentController;
use App\Http\Controllers\Fee\StudentServiceEnrollmentController;

use App\Http\Controllers\Exam\ExamScheduleController;
use App\Http\Controllers\Exam\ExamMarkController;
use App\Http\Controllers\Exam\ExamResultController;
use App\Http\Controllers\Exam\ExamGradeBoundaryController;

use App\Http\Controllers\HolidayController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\Attendance\StudentAttendanceController;
use App\Http\Controllers\Attendance\TeacherAttendanceController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Students
    Route::prefix('students')->name('students.')->group(function () {
        Route::get('/', [StudentController::class, 'index'])->middleware('permission:view-student')->name('index');
        Route::get('/create', [StudentController::class, 'create'])->middleware('permission:create-student')->name('create');
        Route::post('/', [StudentController::class, 'store'])->middleware('permission:create-student')->name('store');
        Route::get('/{student}', [StudentController::class, 'show'])->middleware('permission:view-student')->name('show');
        Route::get('/{student}/edit', [StudentController::class, 'edit'])->middleware('permission:edit-student')->name('edit');
        Route::put('/{student}', [StudentController::class, 'update'])->middleware('permission:edit-student')->name('update');
        Route::delete('/{student}', [StudentController::class, 'destroy'])->middleware('permission:delete-student')->name('destroy');

        // Student Service Enrollments (store only; index moved to /fee/service-enrollments)
        Route::post('{student}/enrollments', [StudentServiceEnrollmentController::class, 'store'])
            ->middleware('permission:create-student-service')
            ->name('enrollments.store');
    });

    // Enrollments (update/destroy/batch-close/switch-station, no student param needed)
    Route::prefix('enrollments')->name('enrollments.')->group(function () {
        Route::post('/batch-close', [StudentServiceEnrollmentController::class, 'batchClose'])->middleware('permission:edit-student-service')->name('batch-close');
        Route::post('/{enrollment}/switch-station', [StudentServiceEnrollmentController::class, 'switchStation'])->middleware('permission:edit-student-service')->name('switch-station');
        Route::put('/{enrollment}', [StudentServiceEnrollmentController::class, 'update'])->middleware('permission:edit-student-service')->name('update');
        Route::delete('/{enrollment}', [StudentServiceEnrollmentController::class, 'destroy'])->middleware('permission:delete-student-service')->name('destroy');
    });

    // Grades
    Route::prefix('grades')->name('grades.')->group(function () {
        Route::get('/', [GradeController::class, 'index'])->middleware('permission:view-grade')->name('index');
        Route::post('/', [GradeController::class, 'store'])->middleware('permission:create-grade')->name('store');
        Route::put('/{grade}', [GradeController::class, 'update'])->middleware('permission:edit-grade')->name('update');
        Route::delete('/{grade}', [GradeController::class, 'destroy'])->middleware('permission:delete-grade')->name('destroy');
    });

    // Sections
    Route::prefix('sections')->name('sections.')->group(function () {
        Route::get('/', [SectionController::class, 'index'])->middleware('permission:view-section')->name('index');
        Route::post('/', [SectionController::class, 'store'])->middleware('permission:create-section')->name('store');
        Route::put('/{section}', [SectionController::class, 'update'])->middleware('permission:edit-section')->name('update');
        Route::delete('/{section}', [SectionController::class, 'destroy'])->middleware('permission:delete-section')->name('destroy');
    });

    // Subjects
    Route::prefix('subjects')->name('subjects.')->group(function () {
        Route::get('/', [SubjectController::class, 'index'])->middleware('permission:view-subject')->name('index');
        Route::post('/', [SubjectController::class, 'store'])->middleware('permission:create-subject')->name('store');
        Route::put('/{subject}', [SubjectController::class, 'update'])->middleware('permission:edit-subject')->name('update');
        Route::delete('/{subject}', [SubjectController::class, 'destroy'])->middleware('permission:delete-subject')->name('destroy');
    });

    // Academic Year
    Route::prefix('academicYear')->name('academicYear.')->group(function () {
        Route::get('/', [AcademicYearController::class, 'index'])->middleware('permission:view-academic-year')->name('index');
        Route::post('/', [AcademicYearController::class, 'store'])->middleware('permission:create-academic-year')->name('store');
        Route::put('/{academicYear}', [AcademicYearController::class, 'update'])->middleware('permission:edit-academic-year')->name('update');
    });

    // Student Types
    Route::prefix('student-types')->name('student-types.')->group(function () {
        Route::get('/', [StudentTypeController::class, 'index'])->middleware('permission:view-student-type')->name('index');
        Route::post('/', [StudentTypeController::class, 'store'])->middleware('permission:create-student-type')->name('store');
        Route::put('/{studentType}', [StudentTypeController::class, 'update'])->middleware('permission:edit-student-type')->name('update');
        Route::delete('/{studentType}', [StudentTypeController::class, 'destroy'])->middleware('permission:delete-student-type')->name('destroy');
    });

    // Student Categories
    Route::prefix('student-categories')->name('student-categories.')->group(function () {
        Route::get('/', [StudentCategoryController::class, 'index'])->middleware('permission:view-student-category')->name('index');
        Route::post('/', [StudentCategoryController::class, 'store'])->middleware('permission:create-student-category')->name('store');
        Route::put('/{studentCategory}', [StudentCategoryController::class, 'update'])->middleware('permission:edit-student-category')->name('update');
        Route::delete('/{studentCategory}', [StudentCategoryController::class, 'destroy'])->middleware('permission:delete-student-category')->name('destroy');
    });

    // Vehicles
    Route::prefix('vehicles')->name('vehicles.')->group(function () {
        Route::get('/', [VehicleController::class, 'index'])->middleware('permission:view-vehicle')->name('index');
        Route::post('/', [VehicleController::class, 'store'])->middleware('permission:create-vehicle')->name('store');
        Route::put('/{vehicle}', [VehicleController::class, 'update'])->middleware('permission:edit-vehicle')->name('update');
        Route::delete('/{vehicle}', [VehicleController::class, 'destroy'])->middleware('permission:delete-vehicle')->name('destroy');
    });

    // Transport Routes
    Route::prefix('transportation/routes')->name('routes.')->group(function () {
        Route::get('/', [TransportRouteController::class, 'index'])->middleware('permission:view-transport-route')->name('index');
        Route::post('/', [TransportRouteController::class, 'store'])->middleware('permission:create-transport-route')->name('store');
        Route::put('/{route}', [TransportRouteController::class, 'update'])->middleware('permission:edit-transport-route')->name('update');
        Route::delete('/{route}', [TransportRouteController::class, 'destroy'])->middleware('permission:delete-transport-route')->name('destroy');
    });

    // Transport Stations
    Route::prefix('transportation/stations')->name('stations.')->group(function () {
        Route::get('/', [TransportationStationController::class, 'index'])->middleware('permission:view-transport-station')->name('index');
        Route::post('/', [TransportationStationController::class, 'store'])->middleware('permission:create-transport-station')->name('store');
        Route::put('/{station}', [TransportationStationController::class, 'update'])->middleware('permission:edit-transport-station')->name('update');
        Route::delete('/{station}', [TransportationStationController::class, 'destroy'])->middleware('permission:delete-transport-station')->name('destroy');
    });

    // Grade Subject Marks
    Route::prefix('grade/subject/marks')->name('marks.')->group(function () {
        Route::get('/', [GradeSubjectMarkController::class, 'index'])->middleware('permission:view-subject')->name('index');
        Route::get('/create', [GradeSubjectMarkController::class, 'create'])->middleware('permission:create-subject')->name('create');
        Route::post('/store-or-update', [GradeSubjectMarkController::class, 'storeOrUpdate'])->middleware('permission:edit-subject')->name('storeOrUpdate');
    });

    // Fee
    Route::prefix('fee')->name('fee.')->group(function () {
        // Fee Types
        Route::prefix('types')->name('types.')->group(function () {
            Route::get('/', [FeeTypeController::class, 'index'])->middleware('permission:view-fee-type')->name('index');
            Route::post('/', [FeeTypeController::class, 'store'])->middleware('permission:create-fee-type')->name('store');
            Route::put('/{type}', [FeeTypeController::class, 'update'])->middleware('permission:edit-fee-type')->name('update');
            Route::delete('/{type}', [FeeTypeController::class, 'destroy'])->middleware('permission:delete-fee-type')->name('destroy');
        });

        // Fee Services (optional services catalog)
        Route::prefix('services')->name('services.')->group(function () {
            Route::get('/', [FeeServiceController::class, 'index'])->middleware('permission:view-fee-service')->name('index');
            Route::post('/', [FeeServiceController::class, 'store'])->middleware('permission:create-fee-service')->name('store');
            Route::put('/{feeService}', [FeeServiceController::class, 'update'])->middleware('permission:edit-fee-service')->name('update');
            Route::delete('/{feeService}', [FeeServiceController::class, 'destroy'])->middleware('permission:delete-fee-service')->name('destroy');
            Route::patch('/{feeService}/toggle-active', [FeeServiceController::class, 'toggleActive'])->middleware('permission:edit-fee-service')->name('toggle-active');
        });

        // Fee Plans (pricing plans per service)
        Route::prefix('plans')->name('plans.')->group(function () {
            Route::get('/', [FeePlanController::class, 'index'])->middleware('permission:view-fee-plan')->name('index');
            Route::post('/', [FeePlanController::class, 'store'])->middleware('permission:create-fee-plan')->name('store');
            Route::put('/{feePlan}', [FeePlanController::class, 'update'])->middleware('permission:edit-fee-plan')->name('update');
            Route::delete('/{feePlan}', [FeePlanController::class, 'destroy'])->middleware('permission:delete-fee-plan')->name('destroy');
            Route::patch('/{feePlan}/toggle-active', [FeePlanController::class, 'toggleActive'])->middleware('permission:edit-fee-plan')->name('toggle-active');
        });

        // Service Enrollments (global filter-based page)
        Route::get('service-enrollments', [StudentServiceEnrollmentController::class, 'index'])
            ->middleware('permission:view-student-service')
            ->name('service-enrollments');

        // Fee Structures
        Route::prefix('structures')->name('structures.')->group(function () {
            Route::get('/', [FeeStructureController::class, 'index'])->middleware('permission:view-fee-structure')->name('index');
            Route::post('/', [FeeStructureController::class, 'store'])->middleware('permission:create-fee-structure')->name('store');
            Route::put('/{structure}', [FeeStructureController::class, 'update'])->middleware('permission:edit-fee-structure')->name('update');
            Route::delete('/{structure}', [FeeStructureController::class, 'destroy'])->middleware('permission:delete-fee-structure')->name('destroy');
        });

        // Fee Discounts
        Route::prefix('discounts')->name('discounts.')->group(function () {
            Route::get('/', [FeeDiscountController::class, 'index'])->middleware('permission:view-fee-discount')->name('index');
            Route::post('/', [FeeDiscountController::class, 'store'])->middleware('permission:create-fee-discount')->name('store');
            Route::put('/{discount}', [FeeDiscountController::class, 'update'])->middleware('permission:edit-fee-discount')->name('update');
            Route::delete('/{discount}', [FeeDiscountController::class, 'destroy'])->middleware('permission:delete-fee-discount')->name('destroy');
        });

        // Fee Assignments
        Route::prefix('assignments')->name('assignments.')->group(function () {
            Route::get('/', [FeeAssignmentController::class, 'index'])->middleware('permission:view-fee-assignment')->name('index');
            Route::post('/reconcile', [FeeAssignmentController::class, 'reconcile'])->middleware('permission:reconcile-fee-assignment')->name('reconcile');
            Route::get('/students', [FeeAssignmentController::class, 'students'])->middleware('permission:view-fee-assignment')->name('students');
        });
    });

    // Staff (Teachers & Employees)
    Route::group(['controller' => StaffController::class], function () {
        Route::prefix('teachers')->name('teachers.')->group(function () {
            Route::get('/', 'index')->middleware('permission:view-staff')->name('index');
            Route::get('/create', 'create')->middleware('permission:create-staff')->name('create');
            Route::post('/', 'store')->middleware('permission:create-staff')->name('store');
            Route::get('/{staff}', 'show')->middleware('permission:view-staff')->name('show');
            Route::get('/{staff}/edit', 'edit')->middleware('permission:edit-staff')->name('edit');
            Route::put('/{staff}', 'update')->middleware('permission:edit-staff')->name('update');
            Route::delete('/{staff}', 'destroy')->middleware('permission:delete-staff')->name('destroy');
        });

        Route::prefix('employees')->name('employees.')->group(function () {
            Route::get('/', 'index')->middleware('permission:view-staff')->name('index');
            Route::get('/create', 'create')->middleware('permission:create-staff')->name('create');
            Route::post('/', 'store')->middleware('permission:create-staff')->name('store');
            Route::get('/{staff}', 'show')->middleware('permission:view-staff')->name('show');
            Route::get('/{staff}/edit', 'edit')->middleware('permission:edit-staff')->name('edit');
            Route::put('/{staff}', 'update')->middleware('permission:edit-staff')->name('update');
            Route::delete('/{staff}', 'destroy')->middleware('permission:delete-staff')->name('destroy');
        });
    });

    // Billing
    Route::prefix('billing/invoices')->name('billing.invoices.')->group(function () {
        Route::get('/', [BillingController::class, 'index'])->middleware('permission:view-billing')->name('index');
        Route::get('/create', [BillingController::class, 'create'])->middleware('permission:create-billing')->name('create');
        Route::post('/', [BillingController::class, 'store'])->middleware('permission:create-billing')->name('store');
        Route::get('/{student}/fees', [BillingController::class, 'studentFees'])->middleware('permission:create-billing')->name('student-fees');
        Route::get('/{collection}/print', [BillingController::class, 'print'])->middleware('permission:print-billing')->name('print');
        Route::post('/{collection}/cancel', [BillingController::class, 'cancel'])->middleware('permission:cancel-billing')->name('cancel');
    });

    // Teacher Subject Assignment
    Route::prefix('teacher-subject-assignment')->name('teacher-subject-assignment.')->group(function () {
        Route::get('/', [TeacherSubjectAssignmentController::class, 'index'])->middleware('permission:view-staff')->name('index');
        Route::get('/create', [TeacherSubjectAssignmentController::class, 'create'])->middleware('permission:edit-staff')->name('create');
        Route::post('/', [TeacherSubjectAssignmentController::class, 'store'])->middleware('permission:edit-staff')->name('store');
        Route::put('/{id}', [TeacherSubjectAssignmentController::class, 'update'])->middleware('permission:edit-staff')->name('update');
        Route::post('/{id}/cancel', [TeacherSubjectAssignmentController::class, 'cancel'])->middleware('permission:edit-staff')->name('cancel');
    });

    // Class Teacher Assignment
    Route::prefix('class-teacher-assignment')->name('class-teacher-assignment.')->group(function () {
        Route::get('/', [ClassTeacherAssignmentController::class, 'index'])->middleware('permission:view-staff')->name('index');
        Route::get('/create', [ClassTeacherAssignmentController::class, 'create'])->middleware('permission:edit-staff')->name('create');
        Route::post('/', [ClassTeacherAssignmentController::class, 'store'])->middleware('permission:edit-staff')->name('store');
        Route::put('/{id}', [ClassTeacherAssignmentController::class, 'update'])->middleware('permission:edit-staff')->name('update');
        Route::post('/{id}/cancel', [ClassTeacherAssignmentController::class, 'cancel'])->middleware('permission:edit-staff')->name('cancel');
    });

    // Exam Schedules
    Route::prefix('exams/schedules')->name('exam.schedules.')->group(function () {
        Route::get('/', [ExamScheduleController::class, 'index'])->middleware('permission:view-exam-schedule')->name('index');
        Route::get('/create', [ExamScheduleController::class, 'create'])->middleware('permission:create-exam-schedule')->name('create');
        Route::post('/', [ExamScheduleController::class, 'store'])->middleware('permission:create-exam-schedule')->name('store');
        Route::get('/{schedule}/edit', [ExamScheduleController::class, 'edit'])->middleware('permission:edit-exam-schedule')->name('edit');
        Route::put('/{schedule}', [ExamScheduleController::class, 'update'])->middleware('permission:edit-exam-schedule')->name('update');
        Route::post('/{schedule}/toggle-publish', [ExamScheduleController::class, 'togglePublish'])->middleware('permission:edit-exam-schedule')->name('toggle-publish');
    });

    // Exam Marks Entry
    Route::prefix('exams/marks')->name('exam.marks.')->group(function () {
        Route::get('/', [ExamMarkController::class, 'index'])->middleware('permission:view-exam-mark')->name('index');
        Route::get('/enrollments', [ExamMarkController::class, 'enrollments'])->middleware('permission:view-exam-mark')->name('enrollments');
        Route::get('/{schedule}/subjects', [ExamMarkController::class, 'scheduleSubjectsList'])->middleware('permission:view-exam-mark')->name('subjects');
        Route::get('/{schedule}/student/{student}/marks', [ExamMarkController::class, 'studentMarks'])->middleware('permission:view-exam-mark')->name('student-marks');
        Route::post('/', [ExamMarkController::class, 'store'])->middleware('permission:create-exam-mark')->name('store');
    });

    // Exam Results
    Route::prefix('exams/results')->name('exam.results.')->group(function () {
        Route::get('/', [ExamResultController::class, 'index'])->middleware('permission:view-exam-result')->name('index');
        Route::get('/{schedule}/student/{student}', [ExamResultController::class, 'studentResult'])->middleware('permission:view-exam-result')->name('student');
        Route::get('/{schedule}/student/{student}/print', [ExamResultController::class, 'print'])->middleware('permission:view-exam-result')->name('print');
    });

    // Users
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [\App\Http\Controllers\UserController::class, 'index'])->middleware('permission:view-user')->name('index');
        Route::get('/create', [\App\Http\Controllers\UserController::class, 'create'])->middleware('permission:create-user')->name('create');
        Route::post('/', [\App\Http\Controllers\UserController::class, 'store'])->middleware('permission:create-user')->name('store');
        Route::get('/{user}/edit', [\App\Http\Controllers\UserController::class, 'edit'])->middleware('permission:edit-user')->name('edit');
        Route::put('/{user}', [\App\Http\Controllers\UserController::class, 'update'])->middleware('permission:edit-user')->name('update');
        Route::delete('/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->middleware('permission:delete-user')->name('destroy');
    });

    // Roles
    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [\App\Http\Controllers\RoleController::class, 'index'])->middleware('permission:view-role')->name('index');
        Route::get('/create', [\App\Http\Controllers\RoleController::class, 'create'])->middleware('permission:create-role')->name('create');
        Route::post('/', [\App\Http\Controllers\RoleController::class, 'store'])->middleware('permission:create-role')->name('store');
        Route::get('/{role}/edit', [\App\Http\Controllers\RoleController::class, 'edit'])->middleware('permission:edit-role')->name('edit');
        Route::put('/{role}', [\App\Http\Controllers\RoleController::class, 'update'])->middleware('permission:edit-role')->name('update');
        Route::delete('/{role}', [\App\Http\Controllers\RoleController::class, 'destroy'])->middleware('permission:delete-role')->name('destroy');
    });


    // Exam Grade Boundaries
    Route::prefix('exams/grade-boundaries')->name('exam.grade-boundaries.')->group(function () {
        Route::get('/', [ExamGradeBoundaryController::class, 'index'])->middleware('permission:view-exam-grade-boundary')->name('index');
        Route::post('/', [ExamGradeBoundaryController::class, 'store'])->middleware('permission:create-exam-grade-boundary')->name('store');
        Route::put('/{examGradeBoundary}', [ExamGradeBoundaryController::class, 'update'])->middleware('permission:edit-exam-grade-boundary')->name('update');
        Route::delete('/{examGradeBoundary}', [ExamGradeBoundaryController::class, 'destroy'])->middleware('permission:delete-exam-grade-boundary')->name('destroy');
    });
    // Leave Types
    Route::prefix('leave/types')->name('leave-types.')->group(function () {
        Route::get('/', [LeaveTypeController::class, 'index'])->middleware('permission:view-leave-type')->name('index');
        Route::get('/create', [LeaveTypeController::class, 'create'])->middleware('permission:create-leave-type')->name('create');
        Route::post('/', [LeaveTypeController::class, 'store'])->middleware('permission:create-leave-type')->name('store');
        Route::get('/{leaveType}/edit', [LeaveTypeController::class, 'edit'])->middleware('permission:edit-leave-type')->name('edit');
        Route::put('/{leaveType}', [LeaveTypeController::class, 'update'])->middleware('permission:edit-leave-type')->name('update');
        Route::delete('/{leaveType}', [LeaveTypeController::class, 'destroy'])->middleware('permission:delete-leave-type')->name('destroy');
        Route::patch('/{leaveType}/toggle-active', [LeaveTypeController::class, 'toggleActive'])->middleware('permission:edit-leave-type')->name('toggle-active');
    });

    // Leave Requests
    Route::prefix('leave/requests')->name('leave-requests.')->group(function () {
        Route::get('/', [LeaveRequestController::class, 'index'])->middleware('permission:view-leave-request')->name('index');
        Route::get('/create', [LeaveRequestController::class, 'create'])->middleware('permission:create-leave-request')->name('create');
        Route::post('/', [LeaveRequestController::class, 'store'])->middleware('permission:create-leave-request')->name('store');
        Route::get('/{leaveRequest}', [LeaveRequestController::class, 'show'])->middleware('permission:view-leave-request')->name('show');
        Route::post('/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->middleware('permission:approve-leave-request')->name('approve');
        Route::post('/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->middleware('permission:approve-leave-request')->name('reject');
        Route::post('/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])->middleware('permission:create-leave-request')->name('cancel');
    });

    // Holidays
    Route::prefix('holidays')->name('holidays.')->group(function () {
        Route::get('/', [HolidayController::class, 'index'])->middleware('permission:view-holiday')->name('index');
        Route::get('/create', [HolidayController::class, 'create'])->middleware('permission:create-holiday')->name('create');
        Route::post('/', [HolidayController::class, 'store'])->middleware('permission:create-holiday')->name('store');
        Route::get('/{holiday}', [HolidayController::class, 'show'])->middleware('permission:view-holiday')->name('show');
        Route::get('/{holiday}/edit', [HolidayController::class, 'edit'])->middleware('permission:edit-holiday')->name('edit');
        Route::put('/{holiday}', [HolidayController::class, 'update'])->middleware('permission:edit-holiday')->name('update');
        Route::delete('/{holiday}', [HolidayController::class, 'destroy'])->middleware('permission:delete-holiday')->name('destroy');
    });

    // Attendance
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::prefix('students')->name('students.')->group(function () {
            Route::get('/', [StudentAttendanceController::class, 'index'])->middleware('permission:view-student-attendance')->name('index');
            Route::post('/', [StudentAttendanceController::class, 'store'])->middleware('permission:mark-student-attendance')->name('store');
        });

        Route::prefix('teachers')->name('teachers.')->group(function () {
            Route::get('/', [TeacherAttendanceController::class, 'index'])->middleware('permission:view-teacher-attendance')->name('index');
            Route::post('/', [TeacherAttendanceController::class, 'store'])->middleware('permission:mark-teacher-attendance')->name('store');
        });
    });
});

require __DIR__ . '/auth.php';
