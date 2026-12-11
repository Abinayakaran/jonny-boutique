<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;

class TeamAndSettingsTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]); // no breach matches
    }

    public function test_owner_can_create_team_member(): void
    {
        $this->admin();

        $this->post('/admin/users', [
            'name' => 'Priya', 'email' => 'PRIYA@Example.test', 'role' => 'editor', 'is_active' => '1',
            'password' => 'StrongPassw0rd!', 'password_confirmation' => 'StrongPassw0rd!',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'priya@example.test')->firstOrFail();
        $this->assertSame(Role::Editor, $user->role);
        $this->assertTrue(Hash::check('StrongPassw0rd!', $user->password));
        $this->assertDatabaseHas('activity_logs', ['event' => 'created', 'subject_type' => User::class, 'subject_id' => $user->id]);
        $this->assertStringNotContainsString('StrongPassw0rd', json_encode(\App\Models\ActivityLog::all()->pluck('changes')));
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $this->admin();
        $this->post('/admin/users', ['name' => 'X', 'email' => 'x@example.test', 'role' => 'editor', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
    }

    public function test_role_cannot_be_escalated_by_mass_assignment(): void
    {
        $this->admin();
        $user = User::factory()->create();
        $this->put(route('admin.users.update', $user), ['name' => 'X', 'email' => $user->email, 'role' => 'superadmin', 'is_active' => '1'])
            ->assertSessionHasErrors('role');
        $this->assertSame(Role::Editor, $user->fresh()->role);
    }

    public function test_last_owner_cannot_be_demoted_or_deactivated(): void
    {
        $owner = $this->admin();

        $this->put(route('admin.users.update', $owner), ['name' => $owner->name, 'email' => $owner->email, 'role' => 'editor', 'is_active' => '1'])
            ->assertSessionHasErrors('role');
        $this->assertSame(Role::Owner, $owner->fresh()->role);

        $other = User::factory()->owner()->create();
        $this->put(route('admin.users.update', $other), ['name' => $other->name, 'email' => $other->email, 'role' => 'owner'])
            ->assertSessionHasNoErrors(); // is_active omitted → deactivated; allowed because $owner remains
        $this->assertFalse($other->fresh()->is_active);

        $this->delete(route('admin.users.destroy', $owner))->assertStatus(422);
    }

    public function test_owner_can_reset_a_colleagues_two_factor(): void
    {
        $this->admin();
        $user = User::factory()->withTwoFactor()->create();

        $this->delete(route('admin.users.reset-2fa', $user))->assertRedirect();
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
        $this->assertDatabaseHas('activity_logs', ['event' => 'two_factor_reset', 'subject_id' => $user->id]);
    }

    public function test_settings_are_validated_and_saved(): void
    {
        $this->admin();
        $valid = ['site_name' => 'Jonny', 'home_meta_title' => 'Jonny Boutique', 'default_meta_description' => 'Kurtas and more.'];

        $this->put('/admin/settings', $valid + ['google_site_verification' => '<meta name="google-site-verification" content="abc">'])
            ->assertSessionHasErrors('google_site_verification');
        $this->put('/admin/settings', $valid + ['social_instagram' => 'javascript:alert(1)'])->assertSessionHasErrors('social_instagram');

        $this->put('/admin/settings', $valid + ['google_site_verification' => 'abc_DEF-123'])->assertSessionHasNoErrors();
        $this->assertSame('abc_DEF-123', Setting::get('google_site_verification'));
        $this->get('/')->assertSee('content="abc_DEF-123"', false);
    }

    public function test_activity_log_lists_and_filters(): void
    {
        $owner = $this->admin();
        $this->put('/admin/settings', ['site_name' => 'Renamed Store', 'home_meta_title' => 'T', 'default_meta_description' => 'D']);

        $this->get('/admin/activity')->assertOk()->assertSee('Renamed Store')->assertSee($owner->name);
        $this->get('/admin/activity?event=login')->assertOk()->assertDontSee('Renamed Store');
        $this->get('/admin/activity?type=../../etc')->assertSessionHasErrors('type');
    }

    public function test_content_crud(): void
    {
        $this->admin(Role::Editor);

        $this->post('/admin/pages', ['title' => 'Shipping Info', 'body' => '<p>Ships fast</p><img src=x onerror=alert(1)>', 'is_published' => '1'])->assertRedirect();
        $page = \App\Models\Page::where('slug', 'shipping-info')->firstOrFail();
        $this->assertStringNotContainsString('onerror', $page->body);
        $this->get('/page/shipping-info')->assertOk()->assertSee('Ships fast');

        $this->post('/admin/banners', ['title' => 'Sale', 'theme' => 'sage', 'cta_url' => 'javascript:alert(1)'])->assertSessionHasErrors('cta_url');
        $this->post('/admin/banners', ['title' => 'Sale', 'theme' => 'sage', 'cta_url' => '/category/kurtas', 'is_active' => '1'])->assertRedirect(route('admin.banners.index'));
        $this->assertDatabaseHas('banners', ['title' => 'Sale', 'sort_order' => 0]);

        $this->post('/admin/categories', ['name' => 'Co-ord Sets', 'is_active' => '1'])->assertRedirect();
        $this->assertDatabaseHas('categories', ['slug' => 'co-ord-sets', 'sort_order' => 0]);
    }

    public function test_category_cannot_become_its_own_descendant(): void
    {
        $this->admin();
        $parent = \App\Models\Category::factory()->create();
        $child = \App\Models\Category::factory()->create(['parent_id' => $parent->id]);

        $this->put(route('admin.categories.update', $parent), ['name' => $parent->name, 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
        $this->assertNull($parent->fresh()->parent_id);
    }
}
