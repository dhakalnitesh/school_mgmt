<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Fee\FeeStructure;
use App\Models\Fee\FeeType;
use App\Models\Grade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeStructureTest extends TestCase
{
    use RefreshDatabase;

    private FeeType $feeType;
    private Grade $grade;
    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-fee-structure', 'create-fee-structure', 'edit-fee-structure', 'delete-fee-structure']);

        $this->feeType = FeeType::create(['name' => 'Tuition Fee', 'code' => 'TUITION', 'frequency' => 'monthly']);
        $this->grade = Grade::create(['name' => 'Class 1', 'code' => 'GRADE_1']);
        $this->year = AcademicYear::factory()->create();
    }

    public function test_index_returns_ok(): void
    {
        $this->get(route('fee.structures.index'))->assertOk();
    }

    public function test_store_creates_structures_batch(): void
    {
        $this->post(route('fee.structures.store'), [
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'structures' => [
                ['fee_type_id' => $this->feeType->id, 'amount' => 1200],
            ],
        ]);

        $this->assertDatabaseHas('fee_structures', [
            'fee_type_id' => $this->feeType->id,
            'grade_id' => $this->grade->id,
            'amount' => 1200,
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('fee.structures.store'), [])
            ->assertSessionHasErrors(['grade_id', 'academic_year_id', 'structures']);
    }

    public function test_store_prevents_duplicate_fee_types_in_batch(): void
    {
        $this->post(route('fee.structures.store'), [
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'structures' => [
                ['fee_type_id' => $this->feeType->id, 'amount' => 1200],
                ['fee_type_id' => $this->feeType->id, 'amount' => 1500],
            ],
        ])->assertSessionHasErrors('structures');
    }

    public function test_update_modifies_structure(): void
    {
        $structure = FeeStructure::create([
            'fee_type_id' => $this->feeType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'amount' => 1000,
        ]);

        $this->put(route('fee.structures.update', $structure->id), [
            'amount' => 2000,
        ]);

        $structure->refresh();
        $this->assertEquals(2000, $structure->amount);
    }

    public function test_update_validates_amount_min_zero(): void
    {
        $structure = FeeStructure::create([
            'fee_type_id' => $this->feeType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'amount' => 1000,
        ]);

        $this->put(route('fee.structures.update', $structure->id), [
            'amount' => -100,
        ])->assertSessionHasErrors('amount');
    }

    public function test_destroy_deletes_structure(): void
    {
        $structure = FeeStructure::create([
            'fee_type_id' => $this->feeType->id,
            'grade_id' => $this->grade->id,
            'academic_year_id' => $this->year->id,
            'amount' => 1000,
        ]);
        $this->delete(route('fee.structures.destroy', $structure->id));
        $this->assertNull(FeeStructure::find($structure->id));
    }
}
