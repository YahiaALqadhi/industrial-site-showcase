<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\SecurityFixtures;
use Tests\TestCase;

class AuthenticationHardeningTest extends TestCase
{
    use RefreshDatabase, SecurityFixtures;

    public function test_password_reset_does_not_disclose_account_existence_or_broker_throttling(): void
    {
        $user = $this->account();
        foreach ([$user->email, 'missing@example.test', $user->email] as $email) {
            $this->post('/forgot-password', ['email' => $email])->assertSessionHasNoErrors()
                ->assertSessionHas('status', __('passwords.sent'));
        }
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_reset_token_is_hashed_single_use_and_cannot_change_roles(): void
    {
        $user = $this->account(User::ROLE_SUPPORT);
        $this->post('/forgot-password', ['email' => $user->email]);
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $stored = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
            $this->assertNotSame($notification->token, $stored);
            $this->assertTrue(Hash::check($notification->token, $stored));
            $payload = [
                'email' => $user->email, 'token' => $notification->token,
                'password' => 'new-test-password', 'password_confirmation' => 'new-test-password',
                'role' => 'super_admin', 'is_active' => false,
            ];
            $this->post('/reset-password', $payload)->assertSessionHasNoErrors()->assertRedirect('/login');
            $this->assertTrue(Hash::check('new-test-password', $user->fresh()->password));
            $this->assertSame(User::ROLE_SUPPORT, $user->fresh()->role);
            $this->assertTrue($user->fresh()->is_active);
            $this->post('/reset-password', $payload)->assertRedirect()->assertSessionHasErrors('email');
            $this->assertTrue(Hash::check('new-test-password', $user->fresh()->password));

            return true;
        });
    }

    public function test_invalid_reset_token_types_are_rejected_before_the_password_broker(): void
    {
        $this->postJson('/reset-password', [
            'email' => 'admin@example.test', 'token' => ['unexpected'],
            'password' => 'new-test-password', 'password_confirmation' => 'new-test-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
    }

    public function test_expired_email_verification_link_is_rejected(): void
    {
        $user = $this->account(User::ROLE_ADMIN, ['email_verified_at' => null]);
        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_stale_password_session_is_invalidated_on_administrative_access(): void
    {
        $user = $this->account();
        $this->actingAs($user)->withSession(['password_hash_web' => Hash::make('previous-password')])->get('/admin')->assertRedirect('/login');
        $this->assertGuest();
    }
}
