<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ProvinceSeeder::class,
            DistrictSeeder::class,
            MunicipalSeeder::class,
            SubjectTypesSeeder::class,
            ExamTypeSeeder::class,
            ExamGradeBoundarySeeder::class,
            // DemoDataSeeder::class,
        ]);

        $user = User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Super User',
                'password' => Hash::make('admin@123'),
            ]
        );
        $user->assignRole('Superadmin');
    }
}
