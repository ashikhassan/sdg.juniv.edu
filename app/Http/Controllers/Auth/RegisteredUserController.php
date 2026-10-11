<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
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
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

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
            ->with('status', 'Registration successful! Your account is currently pending administrator approval. You will be able to log in once approved.');
    }
}
