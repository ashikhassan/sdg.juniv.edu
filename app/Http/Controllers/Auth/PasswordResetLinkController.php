<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\TurnstileRule;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the "forgot password" form.
     */
    public function create(): View
    {
        return view('admin.auth.forgot-password');
    }

    /**
     * Email a reset link. The response is identical whether or not the account exists.
     */
    public function store(Request $request, TurnstileService $turnstile): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $rules = ['email' => ['required', 'email']];
        if ($turnstile->isEnabled()) {
            $rules['cf-turnstile-response'] = ['required', new TurnstileRule];
        }

        $request->validate($rules, ['cf-turnstile-response.required' => 'Please complete the security check.']);

        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'If an account exists for that email, a reset link is on its way. It expires in '.config('auth.passwords.users.expire').' minutes.');
    }
}
