<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 9 — Admin user management (owner-only, staff.manage).
 *
 * List / filter / view users, suspend / reactivate accounts, and
 * change roles. No private contact data is ever included in the
 * payloads: phone numbers are hidden on the User model and are not
 * selected here. Admin accounts are NOT created here — creation
 * stays with the existing CLI create-admin command.
 */
class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->string('search'));
        $role = trim((string) $request->string('role'));
        $status = trim((string) $request->string('status'));

        $users = User::query()
            ->with('roles:id,name')
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($role !== '', fn ($q) => $q->role($role))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user) => $this->toRow($user));

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => ['search' => $search, 'role' => $role, 'status' => $status],
            'roles' => ['super_admin', 'admin_staff', 'customer', 'worker'],
            'assignableRoles' => UserManagementService::ASSIGNABLE_ROLES,
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        Gate::authorize('view', $user);

        $user->load(['roles:id,name', 'workerProfile:id,user_id,display_name,verification_status,publication_status,average_rating,total_completed_jobs']);

        // The admin actions taken on this account, newest first.
        $history = AuditLog::query()
            ->with('actor:id,name')
            ->where('entity_type', User::class)
            ->where('entity_id', $user->id)
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actor_name' => $log->actor?->name,
                'before_changes' => $log->before_changes,
                'after_changes' => $log->after_changes,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Users/Show', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values()->all(),
                'status' => $user->status,
                'preferred_locale' => $user->preferred_locale,
                'email_verified_at' => $user->email_verified_at?->toDateTimeString(),
                'created_at' => $user->created_at?->toDateTimeString(),
                'worker_profile' => $user->workerProfile ? [
                    'display_name' => $user->workerProfile->display_name,
                    'verification_status' => $user->workerProfile->verification_status->value,
                    'publication_status' => $user->workerProfile->publication_status->value,
                    'average_rating' => $user->workerProfile->average_rating,
                    'total_completed_jobs' => $user->workerProfile->total_completed_jobs,
                ] : null,
            ],
            'history' => $history,
            'isSelf' => $request->user()->is($user),
            'assignableRoles' => UserManagementService::ASSIGNABLE_ROLES,
        ]);
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('suspend', $user);

        $this->users->suspend($request->user(), $user);

        return back()->with('success', __('admin.users.suspended_success'));
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('reactivate', $user);

        $this->users->reactivate($request->user(), $user);

        return back()->with('success', __('admin.users.reactivated_success'));
    }

    public function changeRole(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('changeRole', $user);

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:'.implode(',', UserManagementService::ASSIGNABLE_ROLES)],
        ]);

        $this->users->changeRole($request->user(), $user, $validated['role']);

        return back()->with('success', __('admin.users.role_changed'));
    }

    /** @return array<string, mixed> */
    private function toRow(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values()->all(),
            'status' => $user->status,
            'created_at' => $user->created_at?->toDateTimeString(),
        ];
    }
}
