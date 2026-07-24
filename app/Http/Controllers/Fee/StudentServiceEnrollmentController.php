<?php

namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Fee\StudentServiceEnrollment;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\Transportation\TransportAssignment;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use App\Services\Billing\OptionalServiceBillingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentServiceEnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::query()
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($q2) use ($request) {
                    $q2->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('student_code', 'like', '%' . $request->search . '%');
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
            ->when($request->section_id, function ($q) use ($request) {
                $q->whereHas('academicRecords', function ($q2) use ($request) {
                    $q2->where('section_id', $request->section_id);
                });
            })
            ->when($request->fee_service_id, function ($q) use ($request) {
                $q->whereHas('studentServiceEnrollments', function ($q2) use ($request) {
                    $q2->where('fee_service_id', $request->fee_service_id)
                        ->where('status', 'active');
                });
            })
            ->with([
                'academicRecords' => function ($q) {
                    $q->with(['grade:id,name', 'section:id,name']);
                },
                'studentServiceEnrollments' => function ($q) {
                    $q->with(['feeService:id,name,code', 'feePlan:id,name,amount', 'closedBy:id,name', 'transportAssignment.station:id,name'])
                        ->latest();
                },
            ])
            ->latest()
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return Inertia::render('Fee/Enrollment/Index', [
            'students' => $students,
            'services' => FeeService::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'plans' => FeePlan::where('is_active', true)->get(['id', 'fee_service_id', 'academic_year_id', 'grade_id', 'name', 'amount', 'billing_frequency']),
            'routes' => TransportRoute::where('status', true)->orderBy('name')->get(['id', 'name']),

            'stations' => TransportStation::orderBy('name')->get(['id', 'name', 'route_id', 'fee_plan_id', 'pickup_time', 'drop_time', 'academic_year_id']),
            'academicYears' => AcademicYear::orderByDesc('name')->get(['id', 'name']),
            'grades' => Grade::with(['academicYears:id', 'sections:id,name'])->orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['search', 'academic_year_id', 'grade_id', 'section_id', 'fee_service_id', 'per_page']),
        ]);
    }

    public function store(Request $request, Student $student)
    {
        $transportServiceId = FeeService::where('code', 'TRANSPORT')->value('id');

        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'fee_service_id' => 'required|exists:fee_services,id',
            'grade_id' => 'nullable|exists:grades,id',
            'effective_from_bs' => 'required|string',
            'effective_to_bs' => 'nullable|string',
            'remarks' => 'nullable|string|max:500',
            'route_id' => 'nullable|exists:transport_routes,id',
            'station_id' => $request->fee_service_id == $transportServiceId
                ? 'required|exists:transport_stations,id'
                : 'nullable|exists:transport_stations,id',
        ]);

        try {
            DB::transaction(function () use ($validated, $student) {
                // Auto-close previous active enrollment for same service + year
                $activeEnrollment = StudentServiceEnrollment::where('student_id', $student->id)
                    ->where('fee_service_id', $validated['fee_service_id'])
                    ->where('academic_year_id', $validated['academic_year_id'])
                    ->where('status', 'active')
                    ->first();

                if ($activeEnrollment) {
                    if ($validated['effective_from_bs'] <= $activeEnrollment->effective_from_bs) {
                        throw new \RuntimeException(
                            'New start date must be after ' . $activeEnrollment->effective_from_bs . '.'
                        );
                    }

                    $activeEnrollment->update([
                        'status' => 'closed',
                        'effective_to_bs' => $validated['effective_from_bs'],
                        'closed_by' => auth()->id(),
                    ]);
                }

                $service = FeeService::findOrFail($validated['fee_service_id']);

                if ($service->code === 'TRANSPORT') {
                    $station = TransportStation::with('feePlan')->findOrFail($validated['station_id']);
                    $plan = $station->feePlan;

                    if (!$plan) {
                        throw new \RuntimeException('Selected station has no fee plan.');
                    }

                    $enrollment = StudentServiceEnrollment::create([
                        'student_id' => $student->id,
                        'academic_year_id' => $validated['academic_year_id'],
                        'fee_service_id' => $validated['fee_service_id'],
                        'fee_plan_id' => $plan->id,
                        'enrolled_amount' => $plan->amount,
                        'effective_from_bs' => $validated['effective_from_bs'],
                        'effective_to_bs' => $validated['effective_to_bs'] ?? $this->resolveEffectiveToBs($validated['effective_from_bs']),
                        'status' => 'active',
                        'remarks' => $validated['remarks'] ?? null,
                    ]);

                    TransportAssignment::create([
                        'student_service_enrollment_id' => $enrollment->id,
                        'route_id' => $validated['route_id'] ?? $station->route_id,
                        'station_id' => $validated['station_id'],
                        'pick_up_time' => $station->pickup_time,
                        'drop_time' => $station->drop_time,
                    ]);
                } else {
                    if (!$validated['grade_id']) {
                        throw new \RuntimeException('Grade is required for this service.');
                    }

                    $currentBs = substr(\Anuzpandey\LaravelNepaliDate\LaravelNepaliDate::from(now()->toDateString())->toNepaliDate(), 0, 7);

                    $plan = FeePlan::where('fee_service_id', $validated['fee_service_id'])
                        ->where('academic_year_id', $validated['academic_year_id'])
                        ->where('grade_id', $validated['grade_id'])
                        ->where('is_active', true)
                        ->where(function ($q) use ($currentBs) {
                            $q->whereNull('effective_to_bs')
                                ->orWhere('effective_to_bs', '>=', $currentBs);
                        })
                        ->first();

                    if (!$plan) {
                        $plan = FeePlan::where('fee_service_id', $validated['fee_service_id'])
                            ->where('academic_year_id', $validated['academic_year_id'])
                            ->whereNull('grade_id')
                            ->where('is_active', true)
                            ->where(function ($q) use ($currentBs) {
                                $q->whereNull('effective_to_bs')
                                    ->orWhere('effective_to_bs', '>=', $currentBs);
                            })
                            ->first();
                    }

                    if (!$plan) {
                        throw new \RuntimeException('No active fee plan found for this service, academic year, and grade.');
                    }

                    $enrollment = StudentServiceEnrollment::create([
                        'student_id' => $student->id,
                        'academic_year_id' => $validated['academic_year_id'],
                        'fee_service_id' => $validated['fee_service_id'],
                        'fee_plan_id' => $plan->id,
                        'enrolled_amount' => $plan->amount,
                        'effective_from_bs' => $validated['effective_from_bs'],
                        'effective_to_bs' => $validated['effective_to_bs'] ?? null,
                        'status' => 'active',
                        'remarks' => $validated['remarks'] ?? null,
                    ]);
                }

                // Generate FeeDueItems for this enrollment
                $academicYear = AcademicYear::find($validated['academic_year_id']);
                if ($academicYear) {
                    $bsMonths = $this->getBsMonths($academicYear->start_miti, $academicYear->end_miti);
                    app(OptionalServiceBillingService::class)->generateForStudent(
                        $student->id,
                        $academicYear->id,
                        $bsMonths
                    );
                }
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return back()->with('error', 'This student already has an active enrollment for this service and academic year.');
            }
            throw $e;
        } catch (\RuntimeException $e) {
            return back()->withErrors(['effective_from_bs' => $e->getMessage()]);
        }

        return back()->with('success', 'Student enrolled successfully.');
    }

    public function update(Request $request, StudentServiceEnrollment $enrollment)
    {
        // dd($request->all());
        $validated = $request->validate([
            'effective_to_bs' => 'required|string',
            'remarks' => 'required|string|max:500',
        ]);
        if ($validated['effective_to_bs'] < $enrollment->effective_from_bs) {
            return back()->withErrors([
                'effective_to_bs' => 'End date must be on or after ' . $enrollment->effective_from_bs . '.'
            ]);
        }

        $enrollment->update([
            'effective_to_bs' => $validated['effective_to_bs'],
            'status' => 'closed',
            'remarks' => $validated['remarks'],
            'closed_by' => auth()->id(),
        ]);

        return back()->with('success', 'Enrollment closed successfully.');
    }

    // This is new for the multiple service close at once.
    public function batchClose(Request $request)
    {
        $request->validate([
            'closes' => 'required|array|min:1',
            'closes.*.id' => 'required|exists:student_service_enrollments,id',
            'closes.*.effective_to_bs' => 'required|string',
            'closes.*.remarks' => 'required|string|max:500',
        ]);

        $errors = [];
        $enrollments = StudentServiceEnrollment::whereIn('id', collect($request->closes)->pluck('id'))
            ->get()
            ->keyBy('id');

        foreach ($request->closes as $index => $data) {
            $enrollment = $enrollments->get($data['id']);
            if (!$enrollment) continue;

            if ($data['effective_to_bs'] < $enrollment->effective_from_bs) {
                $errors["closes.{$index}.effective_to_bs"] =
                    'End date must be on or after ' . $enrollment->effective_from_bs . '.';
            }
        }

        if (!empty($errors)) {
            return back()->withErrors($errors);
        }

        DB::transaction(function () use ($request) {
            foreach ($request->closes as $data) {
                StudentServiceEnrollment::where('id', $data['id'])->update([
                    'effective_to_bs' => $data['effective_to_bs'],
                    'status' => 'closed',
                    'remarks' => $data['remarks'],
                    'closed_by' => auth()->id(),
                ]);
            }
        });

        $count = count($request->closes);

        return back()->with('success', "{$count} enrollment(s) closed successfully.");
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

    public function switchStation(Request $request, StudentServiceEnrollment $enrollment)
    {
        if ($enrollment->status !== 'active') {
            return back()->with('error', 'Only active enrollments can switch stations.');
        }

        if ($enrollment->feeService?->code !== 'TRANSPORT') {
            return back()->with('error', 'Station switching is only available for transport enrollments.');
        }

        $validated = $request->validate([
            'station_id' => 'required|exists:transport_stations,id',
            'effective_from_bs' => 'required|string',
            'effective_to_bs' => 'nullable|string',
            'remarks' => 'required|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($validated, $enrollment) {
                // Close current enrollment
                $enrollment->update([
                    'status' => 'closed',
                    'effective_to_bs' => $validated['effective_from_bs'],
                    'closed_by' => auth()->id(),
                ]);

                // Resolve FeePlan from new station
                $station = TransportStation::with('feePlan')->findOrFail($validated['station_id']);
                $feePlan = $station->feePlan;

                if (!$feePlan) {
                    throw new \RuntimeException('Selected station has no fee plan.');
                }

                // Delete old enrollment's unpaid FeeDueItems for months after the switch date
                $parts = explode('-', $validated['effective_from_bs']);
                $switchYear = (int) ($parts[0] ?? 0);
                $switchMonth = (int) ($parts[1] ?? 0);

                FeeDueItem::where('student_service_enrollment_id', $enrollment->id)
                    ->where('status', 'pending')
                    ->where(function ($q) use ($switchYear, $switchMonth) {
                        $q->where('billing_year', '>', $switchYear)
                          ->orWhere(function ($q2) use ($switchYear, $switchMonth) {
                              $q2->where('billing_year', '=', $switchYear)
                                 ->where('billing_month', '>', $switchMonth);
                          });
                    })
                    ->delete();

                // Create new enrollment
                $newEnrollment = StudentServiceEnrollment::create([
                    'student_id' => $enrollment->student_id,
                    'academic_year_id' => $enrollment->academic_year_id,
                    'fee_service_id' => $enrollment->fee_service_id,
                    'fee_plan_id' => $feePlan->id,
                    'enrolled_amount' => $feePlan->amount,
                    'effective_from_bs' => $validated['effective_from_bs'],
                    'effective_to_bs' => $validated['effective_to_bs'] ?? $this->resolveEffectiveToBs($validated['effective_from_bs']),
                    'status' => 'active',
                    'remarks' => $validated['remarks'],
                ]);

                // Create transport assignment for new enrollment
                TransportAssignment::create([
                    'student_service_enrollment_id' => $newEnrollment->id,
                    'route_id' => $station->route_id,
                    'station_id' => $station->id,
                    'pick_up_time' => $station->pickup_time,
                    'drop_time' => $station->drop_time,
                ]);

                // Generate FeeDueItems for the new enrollment
                $academicYear = AcademicYear::find($enrollment->academic_year_id);
                if ($academicYear) {
                    $bsMonths = $this->getBsMonths($academicYear->start_miti, $academicYear->end_miti);
                    app(OptionalServiceBillingService::class)->generateForStudent(
                        $newEnrollment->student_id,
                        $academicYear->id,
                        $bsMonths
                    );
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['station_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Station switched successfully.');
    }

    public function destroy(StudentServiceEnrollment $enrollment)
    {
        if ($enrollment->feeDueItems()->exists()) {
            return back()->with('error', 'Cannot delete. This enrollment has billing records. Close it instead.');
        }

        $enrollment->delete();

        return back()->with('success', 'Enrollment deleted successfully.');
    }
}
