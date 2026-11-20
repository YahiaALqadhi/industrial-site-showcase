<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_is_unavailable(): void
    {
        $response = $this->get('/register');

        $response->assertNotFound();
        $this->assertFalse(Route::has('register'));
    }

    public function test_public_post_cannot_create_an_administrator(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->assertGuest();
        $response->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_controller_denies_creation_even_if_routed_again(): void
    {
        Route::post('/test-registration', [RegisteredUserController::class, 'store']);
        Route::get('/test-registration', [RegisteredUserController::class, 'create']);

        $this->get('/test-registration')->assertNotFound();
        $this->post('/test-registration', [
            'name' => 'Attacker', 'email' => 'attacker@example.test',
            'password' => 'password', 'password_confirmation' => 'password',
            'role' => 'admin', 'is_active' => true,
        ])->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }
}
