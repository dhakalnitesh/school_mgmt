<?php

namespace App\Http\Controllers;

use App\Http\Requests\Transport\VehicleStoreRequest;
use App\Http\Requests\Transport\VehicleUpdateRequest;
use App\Models\Staff\Employee;
use App\Models\Staff\Staff;
use App\Models\Vehicle;
use Illuminate\Auth\Events\Validated;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = Vehicle::query()
            ->with(['driver', 'conductor'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('vehicle_number', 'like', "%{$search}%")
                        ->orWhereHas(
                            'driver',
                            fn($d) =>
                            $d->where('name', 'like', "%{$search}%")
                        )
                        ->orWhereHas(
                            'conductor',
                            fn($c) =>
                            $c->where('name', 'like', "%{$search}%")
                        );
                });
            })
            ->when($request->vehicle_type, function ($query, $type) {
                $query->where('vehicle_type', $type);
            })
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();


        $drivers = Staff::where('position', 'Driver')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $conductors = Staff::where('position', 'Conductor')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('Transport/Vehicles/Index', [
            'vehicles' => $vehicles,

            // filters
            'filters' => $request->only([
                'search',
                'vehicle_type',
                'per_page',
            ]),

            'drivers' => $drivers,
            'conductors' => $conductors,
        ]);
    }

    public function store(VehicleStoreRequest $request)
    {
        // dd($request->all()); 
        $validated = $request->all();

        $vehicle = Vehicle::create($validated);

        return back()
            // ->route('vehicles.index')
            ->with('success', 'Vehicle created successfully.');
    }
    public function update(VehicleUpdateRequest $request, Vehicle $vehicle)
    {
        $validated = $request->all();

        $vehicle->update($validated);

        return back()
            ->with('success', 'Vehicle updated successfully.');
    }

    public function destroy($id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $vehicle->delete();

        return back()->with('success', 'Vehicle deleted successfully.');
    }
}
