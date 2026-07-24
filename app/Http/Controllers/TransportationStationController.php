<?php

namespace App\Http\Controllers;

use App\Http\Requests\Transport\StationStoreRequest;
use App\Http\Requests\Transport\StationUpdateRequest;
use App\Models\AcademicYear;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransportationStationController extends Controller
{
    public function index(Request $request)
    {
        $stations = TransportStation::query()
            ->with(['route', 'academicYear', 'feePlan'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%")
                        ->orWhereHas('route', function ($route) use ($search) {
                            $route->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return Inertia::render('Transport/Vehicles/Stations/Index', [
            'stations' => $stations,
            'routes' => TransportRoute::select('id', 'name')->get(),
            'academicYears' => AcademicYear::select('id', 'name')->get(),
            'filters' => [
                'search' => $request->search,
                'status' => $request->status,
                'per_page' => $request->per_page ?? 10,
            ],
        ]);
    }

    public function store(StationStoreRequest $request)
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($validated) {
                $transportService = FeeService::where('code', 'TRANSPORT')->firstOrFail();

                $academicYear = AcademicYear::findOrFail($validated['academic_year_id']);

                $feePlan = FeePlan::create([
                    'fee_service_id' => $transportService->id,
                    'academic_year_id' => $validated['academic_year_id'],
                    'name' => trim($validated['name']),
                    'amount' => $validated['fee'] ?? 0,
                    'billing_frequency' => 'monthly',
                    'effective_from_bs' => substr($academicYear->start_miti, 0, 7),
                    'effective_to_bs' => substr($academicYear->end_miti, 0, 7),
                    'is_active' => true,
                ]);

                TransportStation::create([
                    'name' => trim($validated['name']),
                    'route_id' => $validated['route_id'],
                    'academic_year_id' => $validated['academic_year_id'],
                    'pickup_time' => $validated['pickup_time'] ?? null,
                    'drop_time' => $validated['drop_time'] ?? null,
                    'fee' => $validated['fee'] ?? null,
                    'fee_plan_id' => $feePlan->id,
                    'status' => $validated['status'],
                    'remarks' => $validated['remarks'] ?? null,
                ]);
            });

            return back()->with('success', 'Station created successfully.');
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => 'Something went wrong while creating the station.'])
                ->withInput();
        }
    }

    public function update(StationUpdateRequest $request, TransportStation $station)
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($validated, $station) {
                $station->update([
                    'name' => $validated['name'],
                    'route_id' => $validated['route_id'],
                    'pickup_time' => $validated['pickup_time'] ?? null,
                    'drop_time' => $validated['drop_time'] ?? null,
                    'fee' => $validated['fee'] ?? null,
                    'status' => $validated['status'],
                    'remarks' => $validated['remarks'] ?? null,
                ]);

                if ($station->feePlan) {
                    $feePlanData = [];
                    if ($station->wasChanged('fee')) {
                        $feePlanData['amount'] = $validated['fee'] ?? 0;
                    }
                    if ($station->wasChanged('name')) {
                        $feePlanData['name'] = trim($validated['name']);
                    }
                    if (!empty($feePlanData)) {
                        $station->feePlan->update($feePlanData);
                    }
                }
            });

            return back()->with('success', 'Station updated successfully.');
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => 'Something went wrong while updating station.'])
                ->withInput();
        }
    }

    public function destroy($id)
    {
        $station = TransportStation::findOrFail($id);
        $station->delete();

        return back()->with('success', 'Station deleted successfully.');
    }
}
