<?php

namespace App\Platform\Installer;

use App\Models\Group;
use App\Models\User;
use App\Platform\Settings\CommunitySettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Installs the platform on a configured, empty database. Used by
 * `php artisan platform:install` and the web wizard at /install.
 *
 * Installation is additive only: it runs migrations (never `migrate:fresh`),
 * seeds reference data and creates the first administrator. Once the lock file
 * exists the installer refuses to run again.
 */
class Installer
{
    private ?bool $installed = null;

    public function lockPath(): string
    {
        $path = (string) config('platform.installed_lock', storage_path('app/installed.lock'));

        return preg_match('#^([a-zA-Z]:)?[\\\\/]#', $path) ? $path : base_path($path);
    }

    public function isInstalled(): bool
    {
        if ($this->installed !== null) {
            return $this->installed;
        }
        if (is_file($this->lockPath())) {
            return $this->installed = true;
        }

        // Installations made before the installer existed have no lock file:
        // a migrated database with an administrator counts as installed.
        if ($this->databaseLooksInstalled()) {
            $this->writeLock(['detected' => true]);

            return $this->installed = true;
        }

        return $this->installed = false;
    }

    /** @return array{ok: bool, error: ?string} */
    public function databaseStatus(): array
    {
        try {
            DB::connection()->getPdo();

            return ['ok' => true, 'error' => null];
        } catch (Throwable $e) {
            // The message can contain the host and user name, never the password.
            return ['ok' => false, 'error' => class_basename($e).': '.mb_substr($e->getMessage(), 0, 200)];
        }
    }

    /**
     * @param  array{name: string, email: string, password: string}  $admin
     * @param  array{name: string, tagline?: ?string}  $community
     */
    public function install(array $community, array $admin, ?callable $progress = null): User
    {
        if ($this->isInstalled()) {
            throw new RuntimeException('The platform is already installed.');
        }
        $progress ??= fn (string $step) => null;

        $db = $this->databaseStatus();
        if (! $db['ok']) {
            throw new RuntimeException('Cannot connect to the database. Check the DB_* values in .env. ('.$db['error'].')');
        }
        if (Schema::hasTable('users') && DB::table('users')->exists()) {
            throw new RuntimeException('The database already contains users. Install on an empty database, or restore the installed.lock file if this site is already installed.');
        }

        $progress('Creating database tables');
        Artisan::call('migrate', ['--force' => true]);

        $progress('Adding reference data');
        config(['platform.seed_demo_content' => false]);
        Artisan::call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $progress('Saving community settings');
        app(CommunitySettings::class)->update(array_filter([
            'community.name' => $community['name'],
            'community.tagline' => $community['tagline'] ?? null,
        ], fn ($v) => $v !== null && $v !== ''));

        $progress('Creating the administrator account');
        $user = DB::transaction(function () use ($admin) {
            $user = User::create([
                'name' => $admin['name'],
                'email' => $admin['email'],
                'password' => Hash::make($admin['password']),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('Admin');
            $group = Group::where('name', 'Administrator')->first();
            if ($group) {
                $user->groups()->syncWithoutDetaching([$group->id]);
            }

            return $user;
        });

        $this->writeLock(['admin_id' => $user->id]);
        Log::info('platform.installed', ['version' => config('product.platform.version'), 'admin_id' => $user->id]);

        return $user;
    }

    private function databaseLooksInstalled(): bool
    {
        try {
            if (! Schema::hasTable('migrations') || ! Schema::hasTable('roles') || ! Schema::hasTable('model_has_roles')) {
                return false;
            }

            return DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('roles.name', 'Admin')
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    private function writeLock(array $extra = []): void
    {
        $path = $this->lockPath();
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode([
            'installed_at' => now()->toIso8601String(),
            'version' => config('product.platform.version'),
        ] + $extra, JSON_PRETTY_PRINT)."\n");
        $this->installed = true;
    }
}
