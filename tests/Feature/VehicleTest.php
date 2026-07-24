<?php

namespace Tests\Feature;

use App\Models\Staff\Staff;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleTest extends TestCase
{
    use RefreshDatabase;

    private Staff $driver;
    private Staff $conductor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-vehicle', 'create-vehicle', 'edit-vehicle', 'delete-vehicle']);

        // VehicleStoreRequest requires driver_id and conductor_id
        $provinceId = \Illuminate\Support\Facades\DB::table('provinces')->insertGetId(['province_name' => 'Bagmati']);
        \Illuminate\Support\Facades\DB::table('districts')->insertGetId(['district_name' => 'Kathmandu', 'province_id' => $provinceId]);
        \Illuminate\Support\Facades\DB::table('municipals')->insertGetId(['municipal_name' => 'KMC', 'district_id' => 1]);

        $this->driver = Staff::create([
            'type' => 'non_teaching', 'name' => 'Driver Ram', 'position' => 'Driver',
            'email' => 'driver@test.com', 'phone' => '9800000001', 'gender' => 'male',
            'employment_type' => 'full_time', 'status' => 'active',
        ]);
        $this->conductor = Staff::create([
            'type' => 'non_teaching', 'name' => 'Conductor Shyam', 'position' => 'Conductor',
            'email' => 'conductor@test.com', 'phone' => '9800000002', 'gender' => 'male',
            'employment_type' => 'full_time', 'status' => 'active',
        ]);
    }

    public function test_index_returns_ok(): void
    {
        Vehicle::create([
            'vehicle_number' => 'Ba 1 Ja 1234', 'vehicle_type' => 'Bus',
            'seat_capacity' => 40, 'status' => 'active',
            'driver_id' => $this->driver->id, 'conductor_id' => $this->conductor->id,
        ]);
        $this->get(route('vehicles.index'))->assertOk();
    }

    public function test_store_creates_vehicle(): void
    {
        $this->post(route('vehicles.store'), [
            'vehicle_number' => 'Ba 1 Ja 1234',
            'vehicle_type' => 'Bus',
            'seat_capacity' => 40,
            'status' => 'active',
            'driver_id' => $this->driver->id,
            'conductor_id' => $this->conductor->id,
        ]);

        $this->assertDatabaseHas('vehicles', ['vehicle_number' => 'Ba 1 Ja 1234']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('vehicles.store'), [])
            ->assertSessionHasErrors(['vehicle_number', 'vehicle_type']);
    }

    public function test_update_modifies_vehicle(): void
    {
        $vehicle = Vehicle::create([
            'vehicle_number' => 'Ba 1 Ja 1234', 'vehicle_type' => 'Bus',
            'seat_capacity' => 40, 'status' => 'active',
            'driver_id' => $this->driver->id, 'conductor_id' => $this->conductor->id,
        ]);

        $this->put(route('vehicles.update', $vehicle->id), [
            'vehicle_number' => 'Ba 1 Kha 5678',
            'vehicle_type' => 'Bus',
            'seat_capacity' => 50,
            'status' => 'active',
            'driver_id' => $this->driver->id,
            'conductor_id' => $this->conductor->id,
        ]);

        $vehicle->refresh();
        $this->assertEquals('Ba 1 Kha 5678', $vehicle->vehicle_number);
        $this->assertEquals(50, $vehicle->seat_capacity);
    }

    public function test_destroy_deletes_vehicle(): void
    {
        $vehicle = Vehicle::create([
            'vehicle_number' => 'Ba 1 Ja 1234', 'vehicle_type' => 'Bus',
            'seat_capacity' => 40, 'status' => 'active',
            'driver_id' => $this->driver->id, 'conductor_id' => $this->conductor->id,
        ]);
        $this->delete(route('vehicles.destroy', $vehicle->id));
        $this->assertNull(Vehicle::find($vehicle->id));
    }
}
