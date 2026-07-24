<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Permission;

abstract class TestCase extends BaseTestCase
{
    protected function authUser(array $permissions = []): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }
        if ($permissions) {
            $user->givePermissionTo($permissions);
        }
        $this->actingAs($user);

        return $user;
    }
}
