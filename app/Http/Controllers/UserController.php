<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorizeManage($request);

        $search = $request->string('search')->trim()->value();
        $selectedRole = $request->string('role')->trim()->value();
        $selectedStatus = $request->string('status')->trim()->value();

        $query = User::query()->with('roles')->withCount('activities')
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [User::STATUS_PENDING])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($selectedRole !== '') {
            $query->role($selectedRole);
        }

        if ($selectedStatus !== '') {
            $query->where('status', $selectedStatus);
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = Role::pluck('name', 'name')->all();

        $summary = [
            'total' => User::count(),
            'pending' => User::where('status', User::STATUS_PENDING)->count(),
            'active' => User::where('status', User::STATUS_ACTIVE)->count(),
            'admins' => User::role('admin')->count(),
            'moderators' => User::role('moderator')->count(),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $roles,
            'statuses' => User::STATUSES,
            'search' => $search,
            'selectedRole' => $selectedRole,
            'selectedStatus' => $selectedStatus,
            'summary' => $summary,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        $this->authorizeManage($request);

        return view('admin.users.create', [
            'user' => new User(['status' => User::STATUS_ACTIVE]),
            'roles' => Role::pluck('name', 'name')->all(),
            'statuses' => User::STATUSES,
            'userRole' => 'user',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create(Arr::only($validated, ['name', 'email', 'password', 'status']));
        $user->syncRoles([$validated['role']]);

        AuditLog::record(
            action: 'user_created',
            description: "Created user '{$user->name}' ({$user->email}) with role '{$validated['role']}' and status '{$user->status}'",
            subject: $user,
            properties: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $validated['role'],
                'status' => $user->status,
            ],
            user: $request->user(),
        );

        return redirect()
            ->route('users.index')
            ->with('success', "User '{$user->name}' created successfully.");
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, User $user): View
    {
        $this->authorizeManage($request);

        $user->loadCount('activities');

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::pluck('name', 'name')->all(),
            'statuses' => User::STATUSES,
            'userRole' => $user->getRoleNames()->first() ?? 'user',
            'activityStatusCounts' => $user->activities()
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
            'recentLogs' => AuditLog::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->take(6)
                ->get(),
            'lastLogin' => AuditLog::query()
                ->where('user_id', $user->id)
                ->where('action', 'login')
                ->latest('id')
                ->first(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $oldStatus = $user->status;
        $oldRole = $user->getRoleNames()->first();

        $user->fill(Arr::only($validated, ['name', 'email', 'status']));
        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }
        $user->save();
        $user->syncRoles([$validated['role']]);

        $statusChanged = $oldStatus !== $user->status;
        AuditLog::record(
            action: $statusChanged ? 'user_status_changed' : 'user_updated',
            description: "Updated user '{$user->name}'".($statusChanged ? " (status: {$oldStatus} -> {$user->status})" : ''),
            subject: $user,
            properties: [
                'name' => $user->name,
                'email' => $user->email,
                'old_role' => $oldRole,
                'role' => $validated['role'],
                'old_status' => $oldStatus,
                'new_status' => $user->status,
                'password_reset' => filled($validated['password'] ?? null),
            ],
            user: $request->user(),
        );

        return redirect()
            ->route('users.index')
            ->with('success', "User '{$user->name}' updated successfully.");
    }

    /**
     * Activate a pending registration in one click.
     */
    public function approve(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request);

        if (! $user->isPending()) {
            return back()->with('error', "{$user->name} is not awaiting approval.");
        }

        $user->update(['status' => User::STATUS_ACTIVE]);

        AuditLog::record(
            action: 'user_status_changed',
            description: "Approved registration for '{$user->name}' (status: pending -> active)",
            subject: $user,
            properties: ['old_status' => User::STATUS_PENDING, 'new_status' => User::STATUS_ACTIVE],
            user: $request->user(),
        );

        return back()->with('success', "{$user->name} can now sign in.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request);

        if ($request->user()->is($user)) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account.');
        }

        if ($user->isLastActiveAdmin()) {
            return redirect()->route('users.index')->with('error', 'You cannot delete the only active admin.');
        }

        AuditLog::record(
            action: 'user_deleted',
            description: "Deleted user '{$user->name}' ({$user->email})",
            subject: $user,
            properties: ['name' => $user->name, 'email' => $user->email],
            user: $request->user(),
        );

        $userName = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "User '{$userName}' deleted. Their activities were kept without an author.");
    }

    /**
     * Only admins (or holders of the "manage users" permission) may manage accounts.
     */
    protected function authorizeManage(Request $request): void
    {
        abort_unless($request->user()->isAdmin() || $request->user()->can('manage users'), 403);
    }
}
