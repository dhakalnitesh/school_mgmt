<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();


        // Actions: create, view, edit, delete, cancel, print, mark, reconcile
        $permissions = [
            'student'           => ['create', 'view', 'edit', 'delete'],
            'staff'             => ['create', 'view', 'edit', 'delete'],
            'grade'             => ['create', 'view', 'edit', 'delete'],
            'section'           => ['create', 'view', 'edit', 'delete'],
            'subject'           => ['create', 'view', 'edit', 'delete'],
            'fee-type'          => ['create', 'view', 'edit', 'delete'],
            'fee-service'       => ['create', 'view', 'edit', 'delete'],
            'fee-plan'          => ['create', 'view', 'edit', 'delete'],
            'fee-structure'     => ['create', 'view', 'edit', 'delete'],
            'fee-discount'      => ['create', 'view', 'edit', 'delete'],
            'fee-assignment'    => ['create', 'view', 'edit', 'delete', 'reconcile'],
            'billing'           => ['create', 'view', 'cancel', 'print'],
            'attendance'        => ['mark', 'view'],
            'academic-year'     => ['create', 'view', 'edit', 'delete'],
            'transport'         => ['create', 'view', 'edit', 'delete'],
            'vehicle'           => ['create', 'view', 'edit', 'delete'],
            'transport-route'   => ['create', 'view', 'edit', 'delete'],
            'transport-station' => ['create', 'view', 'edit', 'delete'],
            'student-type'      => ['create', 'view', 'edit', 'delete'],
            'student-category'  => ['create', 'view', 'edit', 'delete'],
            'student-service'   => ['create', 'view', 'edit', 'delete'],
            'exam-type'         => ['create', 'view', 'edit', 'delete'],
            'exam-schedule'     => ['create', 'view', 'edit', 'delete'],
            'exam-mark'         => ['create', 'view', 'edit'],
            'exam-result'       => ['view'],
            'exam-grade-boundary' => ['create', 'view', 'edit', 'delete'],
            'user'              => ['create', 'view', 'edit', 'delete'],
            'role'              => ['create', 'view', 'edit', 'delete'],
            'holiday'           => ['create', 'view', 'edit', 'delete'],
            'leave-type'        => ['create', 'view', 'edit', 'delete'],
            'leave-request'     => ['create', 'view', 'approve'],
        ];

        // Create permissions
        $allPermissionNames = [];
        foreach ($permissions as $module => $actions) {
            foreach ($actions as $action) {
                $name = "{$action}-{$module}";
                $allPermissionNames[] = $name;
                Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            }
        }

        // Create roles
        $superadmin = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);
        $admin      = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $accountant = Role::firstOrCreate(['name' => 'Accountant', 'guard_name' => 'web']);
        $teacher    = Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        $student    = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'web']);

        // Superadmin gets everything
        $superadmin->givePermissionTo(Permission::all());

        // Admin gets full CRUD on all operational modules (no user/role management)
        $admin->givePermissionTo([
            'create-student', 'view-student', 'edit-student', 'delete-student',
            'create-staff', 'view-staff', 'edit-staff', 'delete-staff',
            'create-grade', 'view-grade', 'edit-grade', 'delete-grade',
            'create-section', 'view-section', 'edit-section', 'delete-section',
            'create-subject', 'view-subject', 'edit-subject', 'delete-subject',
            'create-fee-type', 'view-fee-type', 'edit-fee-type',
            'create-fee-service', 'view-fee-service', 'edit-fee-service', 'delete-fee-service',
            'create-fee-plan', 'view-fee-plan', 'edit-fee-plan', 'delete-fee-plan',
            'create-fee-structure', 'view-fee-structure', 'edit-fee-structure',
            'create-fee-discount', 'view-fee-discount', 'edit-fee-discount', 'delete-fee-discount',
            'create-fee-assignment', 'view-fee-assignment', 'edit-fee-assignment', 'delete-fee-assignment',
            'reconcile-fee-assignment',
            'create-billing', 'view-billing', 'cancel-billing', 'print-billing',
            'mark-attendance', 'view-attendance',
            'create-academic-year', 'view-academic-year', 'edit-academic-year', 'delete-academic-year',
            'create-transport', 'view-transport', 'edit-transport', 'delete-transport',
            'create-vehicle', 'view-vehicle', 'edit-vehicle', 'delete-vehicle',
            'create-transport-route', 'view-transport-route', 'edit-transport-route', 'delete-transport-route',
            'create-transport-station', 'view-transport-station', 'edit-transport-station', 'delete-transport-station',
            'create-student-type', 'view-student-type', 'edit-student-type', 'delete-student-type',
            'create-student-category', 'view-student-category', 'edit-student-category', 'delete-student-category',
            'create-exam-type', 'view-exam-type', 'edit-exam-type', 'delete-exam-type',
            'create-exam-schedule', 'view-exam-schedule', 'edit-exam-schedule', 'delete-exam-schedule',
            'create-exam-mark', 'view-exam-mark', 'edit-exam-mark',
            'view-exam-result',
            'create-exam-grade-boundary', 'view-exam-grade-boundary', 'edit-exam-grade-boundary', 'delete-exam-grade-boundary',
            'create-student-service', 'view-student-service', 'edit-student-service', 'delete-student-service',
            'create-leave-type', 'view-leave-type', 'edit-leave-type', 'delete-leave-type',
            'create-leave-request', 'view-leave-request', 'approve-leave-request',
        ]);

        // Accountant: view-only on student/staff/fee, full billing, view attendance, view exam results
        $accountant->givePermissionTo([
            'view-student',
            'view-staff',
            'view-grade', 'view-section', 'view-subject',
            'view-fee-type', 'view-fee-service', 'view-fee-plan', 'view-fee-structure', 'view-fee-discount', 'view-fee-assignment',
            'view-student-service',
            'create-billing', 'view-billing', 'cancel-billing', 'print-billing',
            'view-attendance',
            'view-exam-result',
        ]);

        // Teacher: view students, mark/view attendance, enter/view exam marks
        $teacher->givePermissionTo([
            'view-student',
            'view-fee-service',
            'view-fee-plan',
            'view-student-service',
            'mark-attendance',
            'view-attendance',
            'create-exam-mark',
            'view-exam-mark',
            'edit-exam-mark',
            'view-exam-result',
            'create-leave-request',
            'view-leave-request',
        ]);

        // Student: view own attendance only
        $student->givePermissionTo([
            'view-attendance',
        ]);
    }
}
