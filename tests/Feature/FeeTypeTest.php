<?php

namespace Tests\Feature;

use App\Models\Fee\FeeType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-fee-type', 'create-fee-type', 'edit-fee-type', 'delete-fee-type']);
    }

    public function test_index_returns_ok(): void
    {
        FeeType::create(['name' => 'Tuition Fee', 'code' => 'TUITION', 'frequency' => 'monthly']);
        $this->get(route('fee.types.index'))->assertOk();
    }

    public function test_store_creates_fee_type(): void
    {
        $this->post(route('fee.types.store'), [
            'name' => 'Monthly Tuition Fee',
            'code' => 'MONTHLY_FEE',
            'frequency' => 'monthly',
            'tax_percent' => 0,
            'refundable' => false,
            'fineable' => true,
            'discountable' => true,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('fee_types', ['name' => 'Monthly Tuition Fee']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('fee.types.store'), [])
            ->assertSessionHasErrors(['name', 'frequency']);
    }

    public function test_store_validates_unique_name(): void
    {
        FeeType::create(['name' => 'Tuition Fee', 'code' => 'TUITION', 'frequency' => 'monthly']);
        $this->post(route('fee.types.store'), ['name' => 'Tuition Fee', 'frequency' => 'monthly'])
            ->assertSessionHasErrors('name');
    }

    public function test_store_validates_frequency_enum(): void
    {
        $this->post(route('fee.types.store'), [
            'name' => 'Test',
            'frequency' => 'invalid_freq',
        ])->assertSessionHasErrors('frequency');
    }

    public function test_store_validates_tax_percent_range(): void
    {
        $this->post(route('fee.types.store'), [
            'name' => 'Test',
            'frequency' => 'monthly',
            'tax_percent' => 150,
        ])->assertSessionHasErrors('tax_percent');
    }

    public function test_update_modifies_fee_type(): void
    {
        $type = FeeType::create(['name' => 'Old Name', 'code' => 'OLD', 'frequency' => 'monthly']);

        $this->put(route('fee.types.update', $type->id), [
            'name' => 'New Name',
            'code' => 'NEW',
            'frequency' => 'yearly',
            'tax_percent' => 5,
            'refundable' => true,
            'fineable' => false,
            'discountable' => false,
            'is_active' => true,
        ]);

        $type->refresh();
        $this->assertEquals('New Name', $type->name);
        $this->assertEquals('yearly', $type->frequency);
        $this->assertEquals(5, $type->tax_percent);
    }

    public function test_destroy_deletes_fee_type(): void
    {
        $type = FeeType::create(['name' => 'Test', 'code' => 'TST', 'frequency' => 'monthly']);
        $this->delete(route('fee.types.destroy', $type->id));
        $this->assertNull(FeeType::find($type->id));
    }
}
