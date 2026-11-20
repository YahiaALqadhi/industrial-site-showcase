<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdminAccountService
{
    public function create(User $actor, array $attributes): User
    {
        return DB::transaction(function () use ($actor, $attributes) {
            $users = User::query()->orderBy('id')->lockForUpdate()->get();
            $actor = $users->firstWhere('id', $actor->id);
            abort_unless($actor?->is_active, 403);
            Gate::forUser($actor)->authorize('create', User::class);
            $user = new User;
            $user->forceFill($attributes)->save();
            DB::afterCommit(fn () => Log::notice('Administrator account created.', ['actor_id' => $actor->id, 'target_id' => $user->id]));

            return $user;
        }, 3);
    }

    public function update(User $actor, User $target, array $attributes): void
    {
        DB::transaction(function () use ($actor, $target, $attributes) {
            $users = User::query()->orderBy('id')->lockForUpdate()->get();
            $actor = $users->firstWhere('id', $actor->id);
            $target = $users->firstWhere('id', $target->id);
            abort_unless($actor?->is_active && $target, 403);
            Gate::forUser($actor)->authorize('update', $target);

            $removesSuperAdmin = $attributes['role'] !== User::ROLE_SUPER_ADMIN || ! $attributes['is_active'];
            $removesAdmin = ! in_array($attributes['role'], [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN], true)
                || ! $attributes['is_active'];
            $this->protectAdministrator($users, $target, $removesSuperAdmin, $removesAdmin, 'role');

            if ($target->email !== $attributes['email']) {
                $target->email_verified_at = null;
            }
            // Only the authorized management workflow may assign privileged attributes.
            $target->forceFill($attributes)->save();
            DB::afterCommit(fn () => Log::notice('Administrator account updated.', ['actor_id' => $actor->id, 'target_id' => $target->id]));
        }, 3);
    }

    public function delete(User $actor, User $target, bool $self = false): void
    {
        DB::transaction(function () use ($actor, $target, $self) {
            // All account removals and role changes acquire the same ordered locks.
            $users = User::query()->orderBy('id')->lockForUpdate()->get();
            $actor = $users->firstWhere('id', $actor->id);
            $target = $users->firstWhere('id', $target->id);
            abort_unless($actor?->is_active && $target, 403);
            Gate::forUser($actor)->authorize($self ? 'deleteSelf' : 'delete', $target);
            $this->protectAdministrator($users, $target, true, true, 'delete', $self ? 'userDeletion' : 'default');
            $target->tokens()->delete();
            $target->delete();
            DB::afterCommit(fn () => Log::notice('Account deleted.', ['actor_id' => $actor->id, 'target_id' => $target->id]));
        }, 3);
    }

    private function protectAdministrator(
        Collection $users,
        User $target,
        bool $removesSuperAdmin,
        bool $removesAdmin,
        string $field,
        string $errorBag = 'default'
    ): void {
        if (! $target->is_active) {
            return;
        }

        $others = $users->where('id', '!=', $target->id)->where('is_active', true)->whereNotNull('email_verified_at');
        if (($target->isSuperAdmin() && $removesSuperAdmin && ! $others->contains('role', User::ROLE_SUPER_ADMIN))
            || (in_array($target->role, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN], true) && $removesAdmin
                && ! $others->contains(fn (User $user) => $user->isSuperAdmin() || $user->isAdmin()))) {
            throw ValidationException::withMessages([
                $field => 'This change would remove the last active administrator of this role.',
            ])->errorBag($errorBag);
        }
    }
}
