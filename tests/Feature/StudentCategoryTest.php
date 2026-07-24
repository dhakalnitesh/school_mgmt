<?php

namespace Tests\Feature;

use App\Models\StudentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-student-category', 'create-student-category', 'edit-student-category', 'delete-student-category']);
    }

    public function test_index_returns_ok(): void
    {
        StudentCategory::create(['name' => 'General', 'code' => 'GEN']);
        $this->get(route('student-categories.index'))->assertOk();
    }

    public function test_store_creates_category(): void
    {
        $this->post(route('student-categories.store'), [
            'name' => 'Dalit',
            'code' => 'DAL',
            'description' => 'Dalit category',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('student_categories', ['name' => 'Dalit']);
    }

    public function test_store_validates_required_name(): void
    {
        $this->post(route('student-categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_store_validates_unique_name(): void
    {
        StudentCategory::create(['name' => 'General', 'code' => 'GEN']);
        $this->post(route('student-categories.store'), ['name' => 'General'])
            ->assertSessionHasErrors('name');
    }

    public function test_update_modifies_category(): void
    {
        $cat = StudentCategory::create(['name' => 'General', 'code' => 'GEN']);

        $this->put(route('student-categories.update', $cat->id), [
            'name' => 'General Updated',
            'code' => 'GEN',
        ]);

        $cat->refresh();
        $this->assertEquals('General Updated', $cat->name);
    }

    public function test_destroy_deletes_category(): void
    {
        $cat = StudentCategory::create(['name' => 'General', 'code' => 'GEN']);
        $this->delete(route('student-categories.destroy', $cat->id));
        $this->assertNull(StudentCategory::find($cat->id));
    }
}
