<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Fee\FeeDiscount;
use App\Models\StudentCategory;
use App\Models\StudentType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeDiscountTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-fee-discount', 'create-fee-discount', 'edit-fee-discount', 'delete-fee-discount']);

        $this->year = AcademicYear::factory()->create();
    }

    public function test_index_returns_ok(): void
    {
        FeeDiscount::create(['name' => 'Test Discount', 'type' => 'percentage', 'value' => 10]);
        $this->get(route('fee.discounts.index'))->assertOk();
    }

    public function test_store_creates_discount(): void
    {
        $this->post(route('fee.discounts.store'), [
            'name' => 'Dalit Scholarship 50%',
            'type' => 'percentage',
            'value' => 50,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('fee_discounts', ['name' => 'Dalit Scholarship 50%']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('fee.discounts.store'), [])
            ->assertSessionHasErrors(['name', 'type', 'value']);
    }

    public function test_store_validates_type_enum(): void
    {
        $this->post(route('fee.discounts.store'), [
            'name' => 'Test',
            'type' => 'invalid',
            'value' => 10,
        ])->assertSessionHasErrors('type');
    }

    public function test_store_validates_value_is_numeric(): void
    {
        $this->post(route('fee.discounts.store'), [
            'name' => 'Test',
            'type' => 'percentage',
            'value' => 'abc',
        ])->assertSessionHasErrors('value');
    }

    public function test_store_validates_value_min_zero(): void
    {
        $this->post(route('fee.discounts.store'), [
            'name' => 'Test',
            'type' => 'percentage',
            'value' => -10,
        ])->assertSessionHasErrors('value');
    }

    public function test_store_accepts_related_models(): void
    {
        $cat = StudentCategory::create(['name' => 'Dalit', 'code' => 'DAL']);

        $this->post(route('fee.discounts.store'), [
            'name' => 'Dalit Discount',
            'type' => 'percentage',
            'value' => 50,
            'student_category_id' => $cat->id,
            'academic_year_id' => $this->year->id,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('fee_discounts', [
            'name' => 'Dalit Discount',
            'student_category_id' => $cat->id,
        ]);
    }

    public function test_update_modifies_discount(): void
    {
        $discount = FeeDiscount::create(['name' => 'Old Discount', 'type' => 'percentage', 'value' => 10]);

        $this->put(route('fee.discounts.update', $discount->id), [
            'name' => 'Updated Discount',
            'type' => 'flat',
            'value' => 500,
            'is_active' => false,
        ]);

        $discount->refresh();
        $this->assertEquals('Updated Discount', $discount->name);
        $this->assertEquals('flat', $discount->type);
        $this->assertEquals(500, $discount->value);
    }

    public function test_destroy_deletes_discount(): void
    {
        $discount = FeeDiscount::create(['name' => 'Test', 'type' => 'percentage', 'value' => 10]);
        $this->delete(route('fee.discounts.destroy', $discount->id));
        $this->assertNull(FeeDiscount::find($discount->id));
    }
}
