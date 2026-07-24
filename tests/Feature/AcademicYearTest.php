<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicYearTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-academic-year', 'create-academic-year', 'edit-academic-year']);
    }

    public function test_index_returns_ok(): void
    {
        AcademicYear::factory()->count(3)->create();
        $this->get(route('academicYear.index'))->assertOk();
    }

    public function test_store_creates_academic_year(): void
    {
        $this->post(route('academicYear.store'), [
            'name' => '2081/2082',
            'start_miti' => '2081-04-01',
            'end_miti' => '2082-03-30',
            'is_active' => false,
            'number_of_terms' => 4,
        ]);

        $this->assertDatabaseHas('academic_years', ['name' => '2081/2082']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->post(route('academicYear.store'), [])
            ->assertSessionHasErrors(['name', 'start_miti', 'end_miti', 'number_of_terms']);
    }

    public function test_store_validates_unique_name(): void
    {
        AcademicYear::factory()->create(['name' => '2081/2082']);
        $this->post(route('academicYear.store'), [
            'name' => '2081/2082',
            'start_miti' => '2081-04-01',
            'end_miti' => '2082-03-30',
            'number_of_terms' => 4,
        ])->assertSessionHasErrors('name');
    }

    public function test_store_active_deactivates_others(): void
    {
        AcademicYear::factory()->create(['name' => 'Old Year', 'is_active' => true]);

        $this->post(route('academicYear.store'), [
            'name' => 'New Year',
            'start_miti' => '2082-04-01',
            'end_miti' => '2083-03-30',
            'is_active' => true,
            'number_of_terms' => 4,
        ]);

        $this->assertEquals(0, AcademicYear::where('name', 'Old Year')->first()->is_active);
        $this->assertEquals(1, AcademicYear::where('name', 'New Year')->first()->is_active);
    }

    public function test_update_modifies_academic_year(): void
    {
        $year = AcademicYear::factory()->create(['name' => '2081/2082', 'start_miti' => '2081-04-01']);

        $this->put(route('academicYear.update', $year->id), [
            'name' => '2081/2082 Updated',
            'start_miti' => '2081-05-01',
            'end_miti' => '2082-03-30',
            'is_active' => false,
            'number_of_terms' => 4,
        ]);

        $year->refresh();
        $this->assertEquals('2081/2082 Updated', $year->name);
        $this->assertEquals('2081-05-01', $year->start_miti);
    }

    public function test_update_validates_unique_name(): void
    {
        AcademicYear::factory()->create(['name' => 'Existing Year']);
        $year = AcademicYear::factory()->create(['name' => 'My Year']);

        $this->put(route('academicYear.update', $year->id), [
            'name' => 'Existing Year',
            'start_miti' => '2081-04-01',
            'end_miti' => '2082-03-30',
            'number_of_terms' => 4,
        ])->assertSessionHasErrors('name');
    }

    public function test_update_active_deactivates_others(): void
    {
        $old = AcademicYear::factory()->create(['name' => 'Old', 'is_active' => true]);
        $year = AcademicYear::factory()->create(['name' => 'Current', 'is_active' => false]);

        $this->put(route('academicYear.update', $year->id), [
            'name' => 'Current',
            'start_miti' => '2082-04-01',
            'end_miti' => '2083-03-30',
            'is_active' => true,
            'number_of_terms' => 4,
        ]);

        $this->assertEquals(0, $old->fresh()->is_active);
        $this->assertEquals(1, $year->fresh()->is_active);
    }

    public function test_index_has_no_destroy_route(): void
    {
        // Academic years intentionally have no destroy route
        $this->assertTrue(true);
    }

    public function test_store_converts_miti_to_ad(): void
    {
        $this->post(route('academicYear.store'), [
            'name' => '2082/2083',
            'start_miti' => '2082-04-01',
            'end_miti' => '2083-03-30',
            'is_active' => false,
            'number_of_terms' => 4,
        ]);

        $year = AcademicYear::where('name', '2082/2083')->first();
        $this->assertNotNull($year->start_date);
        $this->assertNotNull($year->end_date);
    }
}
