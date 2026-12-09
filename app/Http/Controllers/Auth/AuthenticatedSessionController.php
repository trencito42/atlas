<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use App\Services\AuditLogger;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // If the user must verify their email and hasn't, redirect to verification notice without logging out
        $user = Auth::user();
        if ($user && $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            // Log this auth attempt
            AuditLogger::logAuth('login_unverified', $request);

            // Don't log out, just redirect to verification notice
            return redirect()->route('verification.notice')->with('status', 'Please verify your email address before accessing the site.');
        }

        // Log successful login
        AuditLogger::logAuth('login', $request);

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Log logout before destroying session
        AuditLogger::logAuth('logout', $request);

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
