<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SecurityFixtures;
use Tests\TestCase;

class AdministratorProtectionTest extends TestCase
{
    use RefreshDatabase, SecurityFixtures;

    public static function unsafeChanges(): array
    {
        return [['admin', true], ['support', true], ['super_admin', false]];
    }

    #[DataProvider('unsafeChanges')]
    public function test_last_active_super_admin_cannot_be_demoted_or_disabled(string $role, bool $active): void
    {
        $super = $this->account(User::ROLE_SUPER_ADMIN);
        $this->account(User::ROLE_SUPER_ADMIN, ['is_active' => false]);
        $this->actingAs($super)->patchJson('/admin/users/'.$super->id, [
            'name' => $super->name, 'email' => $super->email, 'role' => $role, 'is_active' => $active,
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertTrue($super->fresh()->is_active);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $super->fresh()->role);
    }

    public function test_last_active_super_admin_cannot_be_deleted_through_either_route(): void
    {
        $super = $this->account(User::ROLE_SUPER_ADMIN);
        $this->account(User::ROLE_SUPER_ADMIN, ['is_active' => false]);
        $this->account(User::ROLE_SUPER_ADMIN, ['email_verified_at' => null]);
        $this->actingAs($super)->deleteJson('/admin/users/'.$super->id)->assertUnprocessable()->assertJsonValidationErrors('delete');
        $this->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'delete');
        $this->assertAuthenticatedAs($super);
        $this->assertNotNull($super->fresh());
    }

    public function test_only_remaining_admin_without_a_super_admin_cannot_delete_their_account(): void
    {
        $admin = $this->account();
        $this->actingAs($admin)->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'delete');
        $this->assertNotNull($admin->fresh());
    }

    public function test_super_admin_can_delete_their_account_when_another_active_super_admin_exists(): void
    {
        $first = $this->account(User::ROLE_SUPER_ADMIN);
        $remaining = $this->account(User::ROLE_SUPER_ADMIN);
        $first->createToken('test-token');
        $this->actingAs($first)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->assertNull($first->fresh());
        $this->assertNotNull($remaining->fresh());
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertGuest();
    }

    public function test_authorized_role_changes_and_deletion_continue_working(): void
    {
        $actor = $this->account(User::ROLE_SUPER_ADMIN);
        $target = $this->account(User::ROLE_SUPER_ADMIN);
        $this->actingAs($actor)->patchJson('/admin/users/'.$target->id, [
            'name' => $target->name, 'email' => $target->email, 'role' => 'admin', 'is_active' => true,
        ])->assertRedirect();
        $this->assertSame('admin', $target->fresh()->role);
        $this->delete('/admin/users/'.$target->id)->assertRedirect('/admin/users');
        $this->assertNull($target->fresh());
    }

    public function test_admin_and_support_cannot_create_promote_edit_or_delete_accounts(): void
    {
        $target = $this->account(User::ROLE_SUPPORT);
        foreach ([User::ROLE_SUPPORT, User::ROLE_ADMIN] as $role) {
            $this->actingAs($this->account($role));
            $this->postJson('/admin/users', ['role' => 'super_admin'])->assertForbidden();
            $this->patchJson('/admin/users/'.$target->id, ['role' => 'super_admin'])->assertForbidden();
            $this->get('/admin/users/'.$target->id.'/edit')->assertForbidden();
            $this->deleteJson('/admin/users/'.$target->id)->assertForbidden();
        }
        $this->assertSame(User::ROLE_SUPPORT, $target->fresh()->role);
    }

    public function test_only_super_admin_can_provision_an_explicit_role_and_new_account_remains_unverified(): void
    {
        $this->actingAs($this->account(User::ROLE_SUPER_ADMIN))->post('/admin/users', [
            'name' => 'New Admin', 'email' => 'new-admin@example.test', 'role' => 'admin', 'is_active' => true,
            'password' => 'a-strong-test-password', 'password_confirmation' => 'a-strong-test-password',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $created = User::where('email', 'new-admin@example.test')->firstOrFail();
        $this->assertSame('admin', $created->role);
        $this->assertTrue($created->is_active);
        $this->assertNull($created->email_verified_at);
    }

    public function test_admin_editing_an_email_resets_verification_without_changing_role(): void
    {
        $actor = $this->account(User::ROLE_SUPER_ADMIN);
        $target = $this->account();
        $this->actingAs($actor)->patch('/admin/users/'.$target->id, [
            'name' => $target->name, 'email' => 'changed@example.test', 'role' => 'admin', 'is_active' => true,
        ])->assertSessionHasNoErrors();
        $this->assertNull($target->fresh()->email_verified_at);
        $this->assertSame('admin', $target->fresh()->role);
    }

    public function test_account_service_rechecks_a_stale_actors_authority_under_lock(): void
    {
        $actor = $this->account(User::ROLE_SUPER_ADMIN);
        $target = $this->account();
        User::whereKey($actor->id)->update(['role' => 'support']);
        $this->expectException(AuthorizationException::class);
        app(AdminAccountService::class)->delete($actor, $target);
    }
}
