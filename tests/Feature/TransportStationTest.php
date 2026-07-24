<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Transportation\TransportRoute;
use App\Models\Transportation\TransportStation;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransportStationTest extends TestCase
{
    use RefreshDatabase;

    private TransportRoute $route;
    private AcademicYear $academicYear;
    private FeeService $transportService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-transport-station', 'create-transport-station', 'edit-transport-station', 'delete-transport-station']);

        $this->academicYear = AcademicYear::factory()->create();
        $this->transportService = FeeService::create([
            'name' => 'Transportation',
            'code' => 'TRANSPORT',
            'is_active' => true,
        ]);

        $vehicle = Vehicle::create([
            'vehicle_number' => 'Ba 1 Ja 1234',
            'vehicle_type' => 'Bus',
            'seat_capacity' => 40,
            'status' => 'active',
        ]);

        $this->route = TransportRoute::create([
            'name' => 'Route 1',
            'start_point' => 'Start',
            'end_point' => 'End',
            'status' => true,
            'vehicle_id' => $vehicle->id,
        ]);
    }

    public function test_index_returns_ok(): void
    {
        TransportStation::create([
            'name' => 'Station A',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);
        $this->get(route('stations.index'))->assertOk();
    }

    public function test_store_creates_station(): void
    {
        $this->post(route('stations.store'), [
            'name' => 'Koteshwor',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'pickup_time' => '06:30',
            'drop_time' => '16:30',
            'fee' => 500,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('transport_stations', ['name' => 'Koteshwor']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('stations.store'), [])
            ->assertSessionHasErrors(['name', 'route_id', 'academic_year_id', 'status']);
    }

    public function test_store_validates_unique_name_per_route(): void
    {
        TransportStation::create([
            'name' => 'Station A',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $this->post(route('stations.store'), [
            'name' => 'Station A',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ])->assertSessionHasErrors('name');
    }

    public function test_store_validates_time_format(): void
    {
        $this->post(route('stations.store'), [
            'name' => 'Station A',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'pickup_time' => 'invalid',
            'status' => 'active',
        ])->assertSessionHasErrors('pickup_time');
    }

    public function test_store_validates_fee_is_numeric(): void
    {
        $this->post(route('stations.store'), [
            'name' => 'Station A',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'fee' => 'abc',
            'status' => 'active',
        ])->assertSessionHasErrors('fee');
    }

    public function test_update_modifies_station(): void
    {
        $station = TransportStation::create([
            'name' => 'Station A',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'fee' => 500,
            'status' => 'active',
        ]);

        $this->put(route('stations.update', $station->id), [
            'name' => 'Station A Updated',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'fee' => 600,
            'status' => 'inactive',
        ]);

        $station->refresh();
        $this->assertEquals('Station A Updated', $station->name);
        $this->assertEquals(600, $station->fee);
        $this->assertEquals('inactive', $station->status);
    }

    public function test_destroy_deletes_station(): void
    {
        $station = TransportStation::create([
            'name' => 'Station A',
            'route_id' => $this->route->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);
        $this->delete(route('stations.destroy', $station->id));
        $this->assertNull(TransportStation::find($station->id));
    }
}
