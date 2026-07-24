<?php

namespace App\Http\Controllers;

use App\Models\Transportation\TransportRoute;
use App\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TransportRouteController extends Controller
{
    
public function index(Request $request)
{
    $routes = TransportRoute::query()
        ->with('vehicle:id,vehicle_number')

        ->when($request->filled('search'), function ($query) use ($request) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('start_point', 'like', "%{$search}%")
                    ->orWhere('end_point', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', function ($vehicle) use ($search) {
                        $vehicle->where('vehicle_number', 'like', "%{$search}%");
                    });
            });
        })

        ->when($request->filled('status'), function ($query) use ($request) {
            $query->where('status', $request->status);
        })

        ->latest()
        ->paginate($request->per_page ?? 10)
        ->withQueryString();

    return Inertia::render('Transport/Vehicles/Routes/Index', [
        'routes' => $routes,

        'vehicles' => Vehicle::select(
            'id',
            'vehicle_number',
            'vehicle_type'
        )->where('status', 'active')->get(),

        'assigned_vehicle_ids' => TransportRoute::whereNotNull('vehicle_id')
            ->pluck('vehicle_id')
            ->toArray(),

        'filters' => [
            'search' => $request->search,
            'status' => $request->status,
            'per_page' => $request->per_page ?? 10,
        ],
    ]);
}

public function store(Request $request)
{
    // dd($request->all());
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'start_point' => ['required', 'string', 'max:255'],
        'end_point' => ['required', 'string', 'max:255'],
        'remarks' => ['nullable', 'string'],
        'status' => ['required', 'boolean'],
        'vehicle_id' => [
    'required',
    'exists:vehicles,id',
    Rule::unique('transport_routes', 'vehicle_id'),
],
    ]);

    try {
        TransportRoute::create($validated);
    } catch (QueryException $e) {
        if (str_contains($e->getMessage(), 'transport_routes_vehicle_id_unique')) {
            return back()->withErrors([
                'vehicle_id' => 'This vehicle is already assigned to another route.',
            ])->withInput();
        }
        throw $e;
    }

    return redirect()
        ->route('routes.index')
        ->with('success', 'Transport route created successfully.');
}

public function update(Request $request, $id)
{
    $route = TransportRoute::findOrFail($id);

    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'start_point' => ['required', 'string', 'max:255'],
        'end_point' => ['required', 'string', 'max:255'],
        'remarks' => ['nullable', 'string'],
        'status' => ['required', 'boolean'],
        'vehicle_id' => [
    'required',
    'exists:vehicles,id',
    Rule::unique('transport_routes', 'vehicle_id')->ignore($id),
],
    ]);

    try {
        $route->update($validated);
    } catch (QueryException $e) {
        if (str_contains($e->getMessage(), 'transport_routes_vehicle_id_unique')) {
            return back()->withErrors([
                'vehicle_id' => 'This vehicle is already assigned to another route.',
            ])->withInput();
        }
        throw $e;
    }

    return redirect()
        ->route('routes.index')
        ->with('success', 'Transport route updated successfully.');
}

public function destroy($id)
{
    $route=TransportRoute::findOrFail($id);
    $route->delete();

    return back()->with('success', 'Transport route deleted successfully.');
}


}
