<?php

namespace Tests\Feature;

use App\Models\StudentType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authUser(['view-student-type', 'create-student-type', 'edit-student-type', 'delete-student-type']);
    }

    public function test_index_returns_ok(): void
    {
        StudentType::create(['name' => 'Regular', 'code' => 'REG']);
        $this->get(route('student-types.index'))->assertOk();
    }

    public function test_store_creates_student_type(): void
    {
        $this->post(route('student-types.store'), [
            'name' => 'Scholarship',
            'code' => 'SCHLR',
            'description' => 'Scholarship student',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('student_types', ['name' => 'Scholarship']);
    }

    public function test_store_validates_required_name(): void
    {
        $this->post(route('student-types.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_store_validates_unique_name(): void
    {
        StudentType::create(['name' => 'Regular', 'code' => 'REG']);
        $this->post(route('student-types.store'), ['name' => 'Regular'])
            ->assertSessionHasErrors('name');
    }

    public function test_store_validates_unique_code(): void
    {
        StudentType::create(['name' => 'Regular', 'code' => 'REG']);
        $this->post(route('student-types.store'), ['name' => 'New', 'code' => 'REG'])
            ->assertSessionHasErrors('code');
    }

    public function test_update_modifies_student_type(): void
    {
        $type = StudentType::create(['name' => 'Regular', 'code' => 'REG']);

        $this->put(route('student-types.update', $type->id), [
            'name' => 'Regular Updated',
            'code' => 'REG',
        ]);

        $type->refresh();
        $this->assertEquals('Regular Updated', $type->name);
    }

    public function test_destroy_deletes_student_type(): void
    {
        $type = StudentType::create(['name' => 'Regular', 'code' => 'REG']);
        $this->delete(route('student-types.destroy', $type->id));
        $this->assertNull(StudentType::find($type->id));
    }
}
