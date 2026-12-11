<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Most tests focus on authorisation and features; the 2FA requirement has dedicated tests.
        config(['admin.require_two_factor' => false]);
    }

    protected function admin(Role $role = Role::Owner, array $attributes = []): User
    {
        // Reload so every column is present, like a real session user (strict models forbid missing attributes).
        $user = User::factory()->role($role)->create($attributes)->fresh();
        $this->actingAs($user);

        return $user;
    }
}
