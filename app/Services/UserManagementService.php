<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Phase 9 — Admin user management.
 *
 * Suspend / reactivate / role-change for user accounts. All three
 * actions are transactional and audit-logged. Guards (documented
 * here and in PROJECT_PROGRESS.md):
 *
 * - Nobody can suspend or change the role of their own account.
 * - The last super_admin cannot be suspended (the platform must
 *   always have at least one owner account).
 * - A user who holds the super_admin role cannot have their role
 *   changed through the UI at all (the super_admin role is only ever
 *   granted via the CLI create-admin command), and the super_admin
 *   role can never be assigned through the UI either — assignable
 *   roles are customer, worker, and admin_staff only.
 * - Suspending a user revokes their access immediately: login is
 *   rejected in FortifyServiceProvider::authenticateUsing, and an
 *   already-logged-in suspended user is logged out by the
 *   EnsureUserIsActive middleware on their next request.
 */
class UserManagementService
{
    /** Roles the admin UI is allowed to assign. super_admin is excluded by design. */
    public const ASSIGNABLE_ROLES = ['customer', 'worker', 'admin_staff'];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function suspend(User $actor, User $target): void
    {
        $this->assertNotSelf($actor, $target);
        $this->assertNotLastSuperAdmin($target);

        if ($target->status === 'suspended') {
            return;
        }

        DB::transaction(function () use ($actor, $target): void {
            $before = ['status' => $target->status];
            $target->forceFill(['status' => 'suspended'])->save();

            $this->auditLogger->record(
                $actor,
                'user.suspended',
                User::class,
                $target->id,
                $before,
                ['status' => 'suspended'],
                ['target_name' => $target->name],
            );
        });
    }

    public function reactivate(User $actor, User $target): void
    {
        if ($target->status === 'active') {
            return;
        }

        DB::transaction(function () use ($actor, $target): void {
            $before = ['status' => $target->status];
            $target->forceFill(['status' => 'active'])->save();

            $this->auditLogger->record(
                $actor,
                'user.reactivated',
                User::class,
                $target->id,
                $before,
                ['status' => 'active'],
                ['target_name' => $target->name],
            );
        });
    }

    public function changeRole(User $actor, User $target, string $role): void
    {
        $this->assertNotSelf($actor, $target);

        if (! in_array($role, self::ASSIGNABLE_ROLES, true)) {
            throw new HttpException(422, 'That role cannot be assigned from the admin panel.');
        }

        if ($target->hasRole('super_admin')) {
            throw new HttpException(403, 'The role of a super admin cannot be changed from the admin panel.');
        }

        DB::transaction(function () use ($actor, $target, $role): void {
            $before = ['roles' => $target->getRoleNames()->values()->all()];
            $target->syncRoles([$role]);

            $this->auditLogger->record(
                $actor,
                'user.role_changed',
                User::class,
                $target->id,
                $before,
                ['roles' => [$role]],
                ['target_name' => $target->name],
            );
        });
    }

    private function assertNotSelf(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw new HttpException(403, 'You cannot change your own account from the admin panel.');
        }
    }

    private function assertNotLastSuperAdmin(User $target): void
    {
        if (! $target->hasRole('super_admin')) {
            return;
        }

        $activeSuperAdmins = User::role('super_admin')->where('status', 'active')->count();

        if ($activeSuperAdmins <= 1) {
            throw new HttpException(403, 'The last super admin cannot be suspended.');
        }
    }
}
