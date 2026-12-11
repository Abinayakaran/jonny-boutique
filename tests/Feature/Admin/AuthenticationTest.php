<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use PragmaRX\Google2FA\Google2FA;

class AuthenticationTest extends AdminTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/products')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Sign in')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_user_can_sign_in_and_login_is_audited(): void
    {
        $user = User::factory()->owner()->create(['email' => 'owner@example.test']);

        $this->post('/admin/login', ['email' => 'owner@example.test', 'password' => 'password'])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['event' => 'login', 'user_id' => $user->id]);
    }

    public function test_wrong_password_fails_and_is_logged_without_the_password(): void
    {
        User::factory()->create(['email' => 'a@example.test']);

        $this->post('/admin/login', ['email' => 'a@example.test', 'password' => 'wrong-pass'])->assertSessionHasErrors('email');

        $this->assertGuest();
        $log = ActivityLog::where('event', 'login_failed')->firstOrFail();
        $this->assertStringNotContainsString('wrong-pass', json_encode($log->changes));
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        User::factory()->inactive()->create(['email' => 'off@example.test']);

        $this->post('/admin/login', ['email' => 'off@example.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_deactivated_mid_session_is_signed_out(): void
    {
        $user = $this->admin(Role::Editor);
        $user->update(['is_active' => false]);

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        RateLimiter::clear('login');
        User::factory()->create(['email' => 'rl@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'rl@example.test', 'password' => 'nope-'.$i]);
        }

        $this->post('/admin/login', ['email' => 'rl@example.test', 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_user_with_two_factor_must_pass_the_challenge(): void
    {
        $user = User::factory()->owner()->withTwoFactor()->create(['email' => 'tf@example.test']);

        $this->post('/admin/login', ['email' => 'tf@example.test', 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');
        $this->assertGuest();

        $this->post('/admin/two-factor-challenge', ['code' => '000000'])->assertRedirect('/admin/two-factor-challenge');
        $this->assertGuest();

        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));
        $this->post('/admin/two-factor-challenge', ['code' => $code])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_two_factor_setup_is_enforced_when_required(): void
    {
        config(['admin.require_two_factor' => true]);
        $this->admin(Role::Owner);

        $this->get('/admin/products')->assertRedirect(route('admin.security'));
        $this->get('/admin/security')->assertOk()->assertSee('Set up two-factor');
    }

    public function test_two_factor_users_pass_when_required(): void
    {
        config(['admin.require_two_factor' => true]);
        $this->actingAs(User::factory()->owner()->withTwoFactor()->create()->fresh());

        $this->get('/admin')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_registration_is_not_available(): void
    {
        $this->get('/admin/register')->assertNotFound();
        $this->post('/admin/register', ['name' => 'x', 'email' => 'x@example.test', 'password' => 'Password123456', 'password_confirmation' => 'Password123456'])->assertStatus(404);
    }

    public function test_logout(): void
    {
        $this->admin();
        $this->post('/admin/logout')->assertRedirect();
        $this->assertGuest();
    }
}
