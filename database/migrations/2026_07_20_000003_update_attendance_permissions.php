<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $viewStudent = Permission::firstOrCreate(['name' => 'view-student-attendance', 'guard_name' => 'web']);
        $markStudent = Permission::firstOrCreate(['name' => 'mark-student-attendance', 'guard_name' => 'web']);
        $viewTeacher = Permission::firstOrCreate(['name' => 'view-teacher-attendance', 'guard_name' => 'web']);
        $markTeacher = Permission::firstOrCreate(['name' => 'mark-teacher-attendance', 'guard_name' => 'web']);

        $roleAssignments = [
            'Superadmin' => [$viewStudent, $markStudent, $viewTeacher, $markTeacher],
            'Admin' => [$viewStudent, $markStudent, $viewTeacher, $markTeacher],
            'Accountant' => [$viewStudent, $viewTeacher],
            'Teacher' => [$viewStudent, $markStudent],
            'Student' => [$viewStudent],
        ];

        foreach ($roleAssignments as $roleName => $permissions) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }
    }

    public function down(): void
    {
        Permission::whereIn('name', [
            'view-student-attendance',
            'mark-student-attendance',
            'view-teacher-attendance',
            'mark-teacher-attendance',
        ])->delete();
    }
};
