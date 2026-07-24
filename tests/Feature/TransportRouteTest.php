<?php

namespace Tests\Feature;

use App\Models\Transportation\TransportRoute;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransportRouteTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-transport-route', 'create-transport-route', 'edit-transport-route', 'delete-transport-route']);

        $this->vehicle = Vehicle::create([
            'vehicle_number' => 'Ba 1 Ja 1234',
            'vehicle_type' => 'Bus',
            'seat_capacity' => 40,
            'status' => 'active',
        ]);
    }

    public function test_index_returns_ok(): void
    {
        TransportRoute::create([
            'name' => 'Route 1',
            'start_point' => 'Start',
            'end_point' => 'End',
            'status' => true,
            'vehicle_id' => $this->vehicle->id,
        ]);
        $this->get(route('routes.index'))->assertOk();
    }

    public function test_store_creates_route(): void
    {
        $this->post(route('routes.store'), [
            'name' => 'Route 1 — Koteshwor',
            'start_point' => 'Koteshwor',
            'end_point' => 'School',
            'status' => true,
            'vehicle_id' => $this->vehicle->id,
        ]);

        $this->assertDatabaseHas('transport_routes', ['name' => 'Route 1 — Koteshwor']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('routes.store'), [])
            ->assertSessionHasErrors(['name', 'start_point', 'end_point', 'status', 'vehicle_id']);
    }

    public function test_store_validates_vehicle_exists(): void
    {
        $this->post(route('routes.store'), [
            'name' => 'Route 1',
            'start_point' => 'Start',
            'end_point' => 'End',
            'status' => true,
            'vehicle_id' => 999,
        ])->assertSessionHasErrors('vehicle_id');
    }

    public function test_update_modifies_route(): void
    {
        $route = TransportRoute::create([
            'name' => 'Route 1',
            'start_point' => 'Start',
            'end_point' => 'End',
            'status' => true,
            'vehicle_id' => $this->vehicle->id,
        ]);

        $this->put(route('routes.update', $route->id), [
            'name' => 'Route 1 — Updated',
            'start_point' => 'New Start',
            'end_point' => 'New End',
            'status' => false,
            'vehicle_id' => $this->vehicle->id,
        ]);

        $route->refresh();
        $this->assertEquals('Route 1 — Updated', $route->name);
        $this->assertEquals(0, $route->status);
    }

    public function test_destroy_deletes_route(): void
    {
        $route = TransportRoute::create([
            'name' => 'Route 1',
            'start_point' => 'Start',
            'end_point' => 'End',
            'status' => true,
            'vehicle_id' => $this->vehicle->id,
        ]);
        $this->delete(route('routes.destroy', $route->id));
        $this->assertNull(TransportRoute::find($route->id));
    }
}
