<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use PHPUnit\Framework\Attributes\DataProvider;

class AuthorizationTest extends AdminTestCase
{
    private const SECTIONS = [
        '/admin/analytics' => 'analytics.view',
        '/admin/products' => 'catalog.manage',
        '/admin/categories' => 'catalog.manage',
        '/admin/marketplaces' => 'catalog.manage',
        '/admin/pages' => 'content.manage',
        '/admin/banners' => 'content.manage',
        '/admin/settings' => 'settings.manage',
        '/admin/users' => 'users.manage',
        '/admin/activity' => 'audit.view',
    ];

    public static function roles(): array
    {
        return array_map(fn (Role $r) => [$r], array_combine(array_column(Role::cases(), 'value'), Role::cases()));
    }

    #[DataProvider('roles')]
    public function test_each_role_sees_only_its_sections(Role $role): void
    {
        $this->admin($role);

        $this->get('/admin')->assertOk();
        $this->get('/admin/security')->assertOk();

        foreach (self::SECTIONS as $url => $ability) {
            $allowed = $role === Role::Owner || $role->can($ability);
            $this->get($url)->assertStatus($allowed ? 200 : 403);
        }
    }

    public function test_navigation_hides_sections_without_permission(): void
    {
        $this->admin(Role::Analyst);

        $this->get('/admin')->assertOk()
            ->assertSee(route('admin.analytics'))
            ->assertDontSee(route('admin.products.index'))
            ->assertDontSee(route('admin.users.index'));
    }

    public function test_editor_cannot_write_to_restricted_sections(): void
    {
        $this->admin(Role::Editor);

        $this->put('/admin/settings', ['site_name' => 'Hacked'])->assertForbidden();
        $this->post('/admin/users', ['name' => 'x', 'email' => 'x@example.test', 'role' => 'owner'])->assertForbidden();
        $this->get('/admin/analytics/export')->assertForbidden();
    }

    public function test_inactive_owner_loses_super_access(): void
    {
        $user = $this->admin(Role::Owner);
        $user->is_active = false;

        $this->assertFalse($user->can('users.manage'));
    }
}
