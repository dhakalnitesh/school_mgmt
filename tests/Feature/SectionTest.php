<?php

namespace Tests\Feature;

use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-section', 'create-section', 'edit-section', 'delete-section']);
    }

    public function test_index_returns_ok(): void
    {
        Section::factory()->count(3)->create();
        $this->get(route('sections.index'))->assertOk();
    }

    public function test_store_creates_section_with_capacity(): void
    {
        $this->post(route('sections.store'), [
            'name' => 'Section A',
            'capacity' => 50,
        ]);

        $section = Section::where('name', 'Section A')->first();
        $this->assertNotNull($section);
        $this->assertEquals(50, $section->capacity);
    }

    public function test_store_creates_section_without_capacity(): void
    {
        $this->post(route('sections.store'), [
            'name' => 'Section B',
        ]);

        $section = Section::where('name', 'Section B')->first();
        $this->assertNotNull($section);
        $this->assertNull($section->capacity);
    }

    public function test_store_validates_required_name(): void
    {
        $this->post(route('sections.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_store_validates_unique_name(): void
    {
        Section::factory()->create(['name' => 'Existing']);
        $this->post(route('sections.store'), ['name' => 'Existing'])
            ->assertSessionHasErrors('name');
    }

    public function test_store_validates_negative_capacity(): void
    {
        $this->post(route('sections.store'), [
            'name' => 'Test',
            'capacity' => -5,
        ])->assertSessionHasErrors('capacity');
    }

    public function test_store_validates_non_numeric_capacity(): void
    {
        $this->post(route('sections.store'), [
            'name' => 'Test',
            'capacity' => 'abc',
        ])->assertSessionHasErrors('capacity');
    }

    public function test_update_modifies_capacity(): void
    {
        $section = Section::factory()->create(['name' => 'Original', 'capacity' => 30]);

        $this->put(route('sections.update', $section->id), [
            'name' => 'Updated',
            'capacity' => 60,
        ]);

        $section->refresh();
        $this->assertEquals('Updated', $section->name);
        $this->assertEquals(60, $section->capacity);
    }

    public function test_update_clears_capacity(): void
    {
        $section = Section::factory()->create(['name' => 'Test', 'capacity' => 30]);

        $this->put(route('sections.update', $section->id), [
            'name' => 'Test',
            'capacity' => '',
        ]);

        $section->refresh();
        $this->assertNull($section->capacity);
    }

    public function test_update_validates_unique_name(): void
    {
        Section::factory()->create(['name' => 'Existing']);
        $section = Section::factory()->create(['name' => 'Test']);

        $this->put(route('sections.update', $section->id), [
            'name' => 'Existing',
        ])->assertSessionHasErrors('name');
    }

    public function test_destroy_deletes_section(): void
    {
        $section = Section::factory()->create();
        $this->delete(route('sections.destroy', $section->id));
        $this->assertNull(Section::find($section->id));
    }

    public function test_index_displays_capacity(): void
    {
        Section::factory()->create(['name' => 'A', 'capacity' => 50]);
        Section::factory()->create(['name' => 'B', 'capacity' => null]);

        $response = $this->get(route('sections.index'));
        $response->assertSee('50');
    }
}
