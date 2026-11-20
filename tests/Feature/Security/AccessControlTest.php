<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\SecurityFixtures;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase, SecurityFixtures;

    public function test_every_administrative_route_requires_authentication_activation_verification_and_a_known_role(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'admin')) {
                continue;
            }
            foreach (['auth', 'ensureUserIsActive', 'auth.session', 'verified', 'can:viewAdmin,App\Models\User'] as $middleware) {
                $this->assertContains($middleware, $route->gatherMiddleware(), $route->uri());
            }
        }
        foreach (['/admin', '/admin/products', '/admin/categories', '/admin/services', '/admin/inquiries', '/admin/users', '/admin/settings', '/admin/system-health', '/admin/test-email'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
        $this->delete('/admin/inquiries/bulk-delete')->assertRedirect('/login');
    }

    public function test_unrecognized_role_cannot_access_any_administrative_function(): void
    {
        $this->actingAs($this->account('member'));
        foreach (['/admin', '/admin/products', '/admin/inquiries', '/admin/settings', '/admin/users', '/admin/system-health', '/admin/test-email'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_unverified_administrator_must_verify_before_entering_dashboard(): void
    {
        $this->actingAs($this->account(User::ROLE_ADMIN, ['email_verified_at' => null]))
            ->get('/admin')->assertRedirect('/verify-email');
        $this->get('/verify-email')->assertOk();
    }

    public function test_active_authorized_roles_retain_dashboard_access(): void
    {
        foreach ([User::ROLE_SUPPORT, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN] as $role) {
            $this->actingAs($this->account($role))->get('/admin')->assertOk();
        }
    }

    public function test_inactive_account_cannot_login_even_with_correct_password_or_remember_me(): void
    {
        $user = $this->account(User::ROLE_SUPER_ADMIN, ['is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => true])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_role_and_activation_are_protected_from_mass_assignment_and_have_safe_database_defaults(): void
    {
        $user = User::create(['name' => 'Untrusted', 'email' => 'untrusted@example.test', 'password' => 'password', 'role' => 'super_admin', 'is_active' => true]);
        $this->assertSame(User::ROLE_SUPPORT, $user->fresh()->role);
        $this->assertFalse($user->fresh()->is_active);
        DB::table('users')->insert(['name' => 'Raw insert', 'email' => 'raw@example.test', 'password' => $user->password]);
        $raw = User::where('email', 'raw@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_SUPPORT, $raw->role);
        $this->assertFalse($raw->is_active);
    }

    public function test_profile_cannot_assign_privileges_or_verification(): void
    {
        $user = $this->account(User::ROLE_SUPPORT);
        $this->actingAs($user)->patchJson('/profile', [
            'name' => $user->name, 'email' => $user->email,
            'role' => 'super_admin', 'is_active' => true, 'email_verified_at' => now()->toDateTimeString(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['role', 'is_active', 'email_verified_at']);
        $this->assertSame(User::ROLE_SUPPORT, $user->fresh()->role);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = $this->account();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sensitive_routes_are_super_admin_only(): void
    {
        foreach ([User::ROLE_SUPPORT, User::ROLE_ADMIN] as $role) {
            $this->actingAs($this->account($role));
            foreach (['/admin/users', '/admin/test-email', '/admin/system-health'] as $path) {
                $this->get($path)->assertForbidden();
            }
            foreach (['/admin/test-email/send', '/admin/system-health/test-mail', '/admin/system-health/clear-cache'] as $path) {
                $this->post($path)->assertForbidden();
            }
        }
        $this->actingAs($this->account(User::ROLE_SUPER_ADMIN))->get('/admin/users')->assertOk();
    }

    public function test_api_access_rejects_inactive_accounts_and_does_not_serialize_passwords(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $user = $this->account(User::ROLE_ADMIN, ['is_active' => false]);
        $this->actingAs($user, 'sanctum')->getJson('/api/user')->assertForbidden();
        $this->actingAs($this->account(), 'sanctum')->getJson('/api/user')->assertOk()->assertJsonMissingPath('password')->assertJsonMissingPath('remember_token');
    }
}
