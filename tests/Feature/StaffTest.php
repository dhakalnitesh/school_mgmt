<?php

namespace Tests\Feature;

use App\Models\Staff\Staff;
use App\Models\Staff\StaffDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private array $teacherBaseData;
    private array $employeeBaseData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authUser(['view-staff', 'create-staff', 'edit-staff', 'delete-staff']);

        $provinceId = DB::table('provinces')->insertGetId(['province_name' => 'Test Province']);
        $districtId = DB::table('districts')->insertGetId([
            'district_name' => 'Test District', 'province_id' => $provinceId,
        ]);
        DB::table('municipals')->insertGetId([
            'municipal_name' => 'Test Municipal', 'district_id' => $districtId,
        ]);

        $this->teacherBaseData = [
            'name' => 'John Teacher',
            'email' => 'teacher@example.com',
            'phone' => '9876543210',
            'gender' => 'male',
            'position' => 'Secondary Teacher',
            'employment_type' => 'full_time',
            'status' => 'active',
        ];

        $this->employeeBaseData = [
            'name' => 'Jane Employee',
            'email' => 'employee@example.com',
            'phone' => '9876543211',
            'gender' => 'female',
            'position' => 'Accountant',
            'employment_type' => 'full_time',
            'status' => 'active',
        ];
    }

    public function test_teacher_index_returns_ok(): void
    {
        Staff::factory()->teaching()->count(3)->create();

        $response = $this->get(route('teachers.index'));

        $response->assertOk();
    }

    public function test_employee_index_returns_ok(): void
    {
        Staff::factory()->nonTeaching()->count(3)->create();

        $response = $this->get(route('employees.index'));

        $response->assertOk();
    }

    public function test_teacher_create_page_loads(): void
    {
        $response = $this->get(route('teachers.create'));

        $response->assertOk();
    }

    public function test_employee_create_page_loads(): void
    {
        $response = $this->get(route('employees.create'));

        $response->assertOk();
    }

    public function test_teacher_store_creates_staff_and_auto_generates_code(): void
    {
        $response = $this->from(route('teachers.create'))
            ->post(route('teachers.store'), $this->teacherBaseData);

        $response->assertRedirect(route('teachers.index'));
        $this->assertDatabaseHas('staff', [
            'name' => 'John Teacher',
            'type' => 'teaching',
            'email' => 'teacher@example.com',
        ]);

        $staff = Staff::where('email', 'teacher@example.com')->first();
        $this->assertNotNull($staff->employee_code);
        $this->assertStringStartsWith('TCH-' . now()->year . '-', $staff->employee_code);
        $this->assertStringEndsWith(str_pad($staff->id, 4, '0', STR_PAD_LEFT), $staff->employee_code);

        $this->assertDatabaseHas('staff_documents', [
            'staff_id' => $staff->id,
        ]);
    }

    public function test_employee_store_creates_staff_and_auto_generates_code(): void
    {
        $response = $this->from(route('employees.create'))
            ->post(route('employees.store'), $this->employeeBaseData);

        $response->assertRedirect(route('employees.index'));
        $response->assertSessionHas('success');        $this->assertDatabaseHas('staff', [
            'name' => 'Jane Employee',
            'type' => 'non_teaching',
            'email' => 'employee@example.com',
        ]);

        $staff = Staff::where('email', 'employee@example.com')->first();
        $this->assertNotNull($staff->employee_code);
        $this->assertStringStartsWith('EMP-' . now()->year . '-', $staff->employee_code);

        $this->assertDatabaseHas('staff_documents', [
            'staff_id' => $staff->id,
        ]);
    }

    public function test_teacher_store_validates_required_fields(): void
    {
        $response = $this->from(route('teachers.create'))
            ->post(route('teachers.store'), []);

        $response->assertRedirect(route('teachers.create'));
        $response->assertSessionHasErrors(['name', 'employment_type', 'status']);
    }

    public function test_employee_store_validates_required_fields(): void
    {
        $response = $this->from(route('employees.create'))
            ->post(route('employees.store'), []);

        $response->assertRedirect(route('employees.create'));
        $response->assertSessionHasErrors(['name', 'position', 'employment_type', 'status']);
    }

    public function test_teacher_show_displays_staff(): void
    {
        $staff = Staff::factory()->teaching()->create();

        $response = $this->get(route('teachers.show', $staff));

        $response->assertOk();
    }

    public function test_employee_show_displays_staff(): void
    {
        $staff = Staff::factory()->nonTeaching()->create();

        $response = $this->get(route('employees.show', $staff));

        $response->assertOk();
    }

    public function test_teacher_edit_page_loads(): void
    {
        $staff = Staff::factory()->teaching()->create();

        $response = $this->get(route('teachers.edit', $staff));

        $response->assertOk();
    }

    public function test_employee_edit_page_loads(): void
    {
        $staff = Staff::factory()->nonTeaching()->create();

        $response = $this->get(route('employees.edit', $staff));

        $response->assertOk();
    }

    public function test_teacher_update_modifies_staff(): void
    {
        $staff = Staff::factory()->teaching()->create();

        $response = $this->from(route('teachers.edit', $staff))
            ->put(route('teachers.update', $staff), [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'employment_type' => 'part_time',
                'status' => 'active',
            ]);

        $response->assertRedirect(route('teachers.index'));
        $response->assertSessionHas('success');        $this->assertDatabaseHas('staff', [
            'id' => $staff->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'employment_type' => 'part_time',
        ]);
    }

    public function test_employee_update_modifies_staff(): void
    {
        $staff = Staff::factory()->nonTeaching()->create();

        $response = $this->from(route('employees.edit', $staff))
            ->put(route('employees.update', $staff), [
                'name' => 'Updated Employee',
                'email' => 'updated-emp@example.com',
                'position' => 'Librarian',
                'employment_type' => 'contract',
                'status' => 'active',
            ]);

        $response->assertRedirect(route('employees.index'));
        $response->assertSessionHas('success');        $this->assertDatabaseHas('staff', [
            'id' => $staff->id,
            'name' => 'Updated Employee',
            'position' => 'Librarian',
            'employment_type' => 'contract',
        ]);
    }

    public function test_teacher_update_does_not_overwrite_employee_code(): void
    {
        $staff = Staff::factory()->teaching()->create([
            'employee_code' => 'TCH-2026-0001',
        ]);

        $response = $this->from(route('teachers.edit', $staff))
            ->put(route('teachers.update', $staff), [
                'name' => 'Still Same Code',
                'employment_type' => 'full_time',
                'status' => 'active',
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('staff', [
            'id' => $staff->id,
            'employee_code' => 'TCH-2026-0001',
        ]);
    }

    public function test_teacher_store_handles_file_uploads(): void
    {
        Storage::fake('public');

        $response = $this->from(route('teachers.create'))
            ->post(route('teachers.store'), array_merge($this->teacherBaseData, [
                'passport_photo' => UploadedFile::fake()->image('photo.jpg'),
                'resume_cv' => UploadedFile::fake()->create('cv.pdf', 500),
            ]));

        $response->assertSessionHas('success');

        $staff = Staff::where('email', 'teacher@example.com')->first();
        $this->assertNotNull($staff);

        $document = StaffDocument::where('staff_id', $staff->id)->first();
        $this->assertNotNull($document->passport_photo);
        $this->assertNotNull($document->resume_cv);
        Storage::disk('public')->assertExists($document->passport_photo);
        Storage::disk('public')->assertExists($document->resume_cv);
    }

    public function test_teacher_destroy_deletes_staff(): void
    {
        $staff = Staff::factory()->teaching()->create();

        $response = $this->delete(route('teachers.destroy', $staff));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('staff', ['id' => $staff->id]);
    }

    public function test_employee_destroy_deletes_staff(): void
    {
        $staff = Staff::factory()->nonTeaching()->create();

        $response = $this->delete(route('employees.destroy', $staff));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('staff', ['id' => $staff->id]);
    }

    public function test_teacher_index_filters_by_search(): void
    {
        Staff::factory()->teaching()->create(['name' => 'John Teacher']);
        Staff::factory()->teaching()->create(['name' => 'Jane Teacher']);

        $response = $this->get(route('teachers.index', ['search' => 'John']));

        $response->assertOk();
    }

    public function test_employee_index_filters_by_position(): void
    {
        Staff::factory()->nonTeaching()->create(['position' => 'Accountant']);
        Staff::factory()->nonTeaching()->create(['position' => 'Librarian']);

        $response = $this->get(route('employees.index', ['position' => 'Accountant']));

        $response->assertOk();
    }

    public function test_teacher_store_rejects_duplicate_email(): void
    {
        Staff::factory()->teaching()->create(['email' => 'existing@example.com']);

        $response = $this->from(route('teachers.create'))
            ->post(route('teachers.store'), array_merge($this->teacherBaseData, [
                'email' => 'existing@example.com',
            ]));

        $response->assertRedirect(route('teachers.create'));
        $response->assertSessionHasErrors('email');
    }

    public function test_multiple_teachers_get_unique_codes(): void
    {
        $staff1 = Staff::factory()->teaching()->create();
        $staff2 = Staff::factory()->teaching()->create();

        $this->assertNotEquals($staff1->employee_code, $staff2->employee_code);
    }

    public function test_teacher_store_sets_correct_type(): void
    {
        $this->from(route('teachers.create'))
            ->post(route('teachers.store'), $this->teacherBaseData);

        $this->assertDatabaseHas('staff', [
            'email' => 'teacher@example.com',
            'type' => 'teaching',
        ]);
    }

    public function test_employee_store_sets_correct_type(): void
    {
        $this->from(route('employees.create'))
            ->post(route('employees.store'), $this->employeeBaseData);

        $this->assertDatabaseHas('staff', [
            'email' => 'employee@example.com',
            'type' => 'non_teaching',
        ]);
    }
}
