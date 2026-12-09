<?php

namespace App\Http\Controllers;

use App\Platform\Health\HealthChecker;
use App\Platform\Installer\Installer;
use App\Support\Username;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Web installer (/install). Assumes .env already holds the database
 * credentials and APP_KEY; it never writes .env. Disappears (404) once the
 * platform is installed.
 */
class InstallController extends Controller
{
    private const REQUIREMENT_KEYS = ['php', 'extensions', 'extensions.recommended', 'app_key', 'storage', 'disk'];

    public function show(Installer $installer, HealthChecker $health)
    {
        abort_if($installer->isInstalled(), 404);

        $checks = array_values(array_filter($health->run(), fn ($c) => in_array($c->key, self::REQUIREMENT_KEYS, true)));

        return view('install.index', [
            'checks' => $checks,
            'database' => $installer->databaseStatus(),
            'ready' => $health->passes($checks),
            'needsToken' => (bool) config('platform.install_token'),
        ]);
    }

    public function store(Request $request, Installer $installer, HealthChecker $health)
    {
        abort_if($installer->isInstalled(), 404);

        $key = 'install:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['token' => 'Too many attempts. Try again in a few minutes.']);
        }
        RateLimiter::hit($key, 300);

        $token = config('platform.install_token');
        $data = $request->validate([
            'token' => $token ? ['required', 'string'] : ['nullable'],
            'community_name' => ['required', 'string', 'min:2', 'max:80'],
            'admin_name' => array_values(array_filter(Username::rules(), fn ($r) => ! is_string($r) || ! str_starts_with($r, 'unique'))),
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);
        if ($token && ! hash_equals((string) $token, (string) $data['token'])) {
            throw ValidationException::withMessages(['token' => 'The install token is not correct.']);
        }

        $checks = array_values(array_filter($health->run(), fn ($c) => in_array($c->key, self::REQUIREMENT_KEYS, true)));
        if (! $health->passes($checks)) {
            return back()->withInput()->with('error', 'Some requirements are not met yet.');
        }

        try {
            $installer->install(
                ['name' => $data['community_name']],
                ['name' => $data['admin_name'], 'email' => $data['admin_email'], 'password' => $data['admin_password']],
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput($request->except('admin_password', 'admin_password_confirmation', 'token'))
                ->with('error', 'Installation failed: '.$e->getMessage());
        }

        RateLimiter::clear($key);

        return redirect('/login')->with('status', 'Installation complete. Sign in with your administrator account.');
    }
}
