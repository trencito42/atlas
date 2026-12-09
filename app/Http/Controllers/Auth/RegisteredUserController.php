<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\AuditLogger;
use App\Services\Security\TurnstileVerifier;
use App\Support\Username;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $request->validate([
            'name' => Username::rules(),
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::min(8)],
            'cf-turnstile-response' => ['nullable', 'string', 'max:2048'],
        ]);

        if (! $turnstile->passes($request->input('cf-turnstile-response'), $request->ip())) {
            return back()
                ->withErrors(['cf-turnstile-response' => 'Security check failed. Please try again.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Ensure new users receive the default Member role and group (if configured)
        try {
            // Assign Spatie role if available
            if (method_exists($user, 'assignRole')) {
                $user->assignRole('Member');
            }

            // Attach the Member group if it exists
            $memberGroup = Group::where('name', 'Member')->first();
            if ($memberGroup) {
                $user->groups()->sync([$memberGroup->id]);
            }
        } catch (\Throwable $e) {
            // Don't block registration if role/group assignment fails; just log
            \Log::warning('Failed to assign default member role/group: '.$e->getMessage());
        }

        event(new Registered($user));

        Auth::login($user);

        // Log user registration
        AuditLogger::logProfile('register', $user->id, [
            'registration_method' => 'web_form',
        ], $request);

        return redirect(RouteServiceProvider::HOME);
    }
}
