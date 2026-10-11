<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('manage users') || $request->user()->isAdmin(), 403);

        $search = $request->string('search')->trim()->value();
        $selectedRole = $request->string('role')->trim()->value();
        $selectedStatus = $request->string('status')->trim()->value();

        $query = User::query()->with('roles')->withCount(['activities', 'events'])->latest();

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

        $users = $query->paginate(10)->withQueryString();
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
        abort_unless($request->user()->can('manage users') || $request->user()->isAdmin(), 403);

        return view('admin.users.create', [
            'roles' => Role::pluck('name', 'name')->all(),
            'statuses' => User::STATUSES,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('manage users') || $request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', Password::defaults()],
            'role' => ['required', 'string', 'exists:roles,name'],
            'status' => ['required', 'string', Rule::in([User::STATUS_PENDING, User::STATUS_ACTIVE, User::STATUS_SUSPENDED])],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'status' => $validated['status'],
        ]);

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
        abort_unless($request->user()->can('manage users') || $request->user()->isAdmin(), 403);

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::pluck('name', 'name')->all(),
            'statuses' => User::STATUSES,
            'userRole' => $user->roles->first()?->name ?? 'user',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('manage users') || $request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'password' => ['nullable', Password::defaults()],
            'role' => ['required', 'string', 'exists:roles,name'],
            'status' => ['required', 'string', Rule::in([User::STATUS_PENDING, User::STATUS_ACTIVE, User::STATUS_SUSPENDED])],
        ]);

        $oldStatus = $user->status;
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->status = $validated['status'];

        if (! empty($validated['password'])) {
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
                'role' => $validated['role'],
                'old_status' => $oldStatus,
                'new_status' => $user->status,
            ],
            user: $request->user(),
        );

        return redirect()
            ->route('users.index')
            ->with('success', "User '{$user->name}' updated successfully.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('manage users') || $request->user()->isAdmin(), 403);

        if ($request->user()->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        $userName = $user->name;
        $userEmail = $user->email;

        AuditLog::record(
            action: 'user_deleted',
            description: "Deleted user '{$userName}' ({$userEmail})",
            subject: $user,
            properties: [
                'name' => $userName,
                'email' => $userEmail,
            ],
            user: $request->user(),
        );

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "User '{$userName}' deleted successfully.");
    }
}
