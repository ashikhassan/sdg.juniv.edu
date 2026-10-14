<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('admin.register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'status' => User::STATUS_PENDING,
        ]);

        $user->assignRole('user');

        AuditLog::record(
            action: 'user_registered',
            description: "New user '{$user->name}' ({$user->email}) registered with pending status",
            subject: $user,
            properties: ['name' => $user->name, 'email' => $user->email, 'status' => $user->status],
            user: $user,
        );

        return redirect()
            ->route('login')
            ->with('status', 'Thanks! Your request was received. You can sign in once an administrator approves your account.');
    }
}
