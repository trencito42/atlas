<?php

namespace App\Platform\Health;

use App\Platform\Licensing\LicenceManager;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleState;
use App\Platform\Themes\ThemeManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Installation health checks, shared by Admin → System health,
 * `php artisan platform:health`, the installer and the updater.
 */
class HealthChecker
{
    public const SCHEDULER_HEARTBEAT = 'platform.scheduler.heartbeat';

    public const REQUIRED_EXTENSIONS = ['pdo_mysql', 'mbstring', 'openssl', 'sodium', 'fileinfo', 'tokenizer', 'ctype', 'json', 'curl'];

    public const RECOMMENDED_EXTENSIONS = ['gd', 'intl', 'zip', 'bcmath'];

    public function __construct(private readonly Application $app) {}

    /** @return list<HealthCheck> */
    public function run(): array
    {
        $checks = [];
        foreach ([
            'php', 'extensions', 'environment', 'appKey', 'database', 'migrations', 'cache',
            'storage', 'storageLink', 'queue', 'scheduler', 'mail', 'modules', 'theme', 'licence', 'disk',
        ] as $method) {
            try {
                $result = $this->{$method}();
                foreach (is_array($result) ? $result : [$result] as $check) {
                    $checks[] = $check;
                }
            } catch (Throwable $e) {
                $checks[] = HealthCheck::error($method, ucfirst($method), 'Check failed: '.class_basename($e).'.');
            }
        }

        return $checks;
    }

    /** True when no check reports an error (warnings are allowed). */
    public function passes(?array $checks = null): bool
    {
        foreach ($checks ?? $this->run() as $check) {
            if ($check->status === HealthCheck::ERROR) {
                return false;
            }
        }

        return true;
    }

    private function php(): HealthCheck
    {
        $ok = version_compare(PHP_VERSION, '8.3.0', '>=');

        return $ok
            ? HealthCheck::ok('php', 'PHP version', PHP_VERSION)
            : HealthCheck::error('php', 'PHP version', PHP_VERSION.' (8.3 or newer required)');
    }

    private function extensions(): array
    {
        $missing = array_values(array_filter(self::REQUIRED_EXTENSIONS, fn ($e) => ! extension_loaded($e)));
        $missingRecommended = array_values(array_filter(self::RECOMMENDED_EXTENSIONS, fn ($e) => ! extension_loaded($e)));

        return [
            $missing
                ? HealthCheck::error('extensions', 'Required PHP extensions', 'Missing: '.implode(', ', $missing))
                : HealthCheck::ok('extensions', 'Required PHP extensions', 'All present'),
            $missingRecommended
                ? HealthCheck::warning('extensions.recommended', 'Recommended PHP extensions', 'Missing: '.implode(', ', $missingRecommended))
                : HealthCheck::ok('extensions.recommended', 'Recommended PHP extensions', 'All present'),
        ];
    }

    private function environment(): array
    {
        $env = (string) $this->app->environment();
        $debug = (bool) config('app.debug');
        $checks = [HealthCheck::ok('environment', 'Environment', $env.' · Laravel '.$this->app->version())];
        if ($debug && $env === 'production') {
            $checks[] = HealthCheck::error('debug', 'Debug mode', 'APP_DEBUG is on in production. It exposes stack traces and configuration.', 'Set APP_DEBUG=false in .env.');
        } elseif ($debug) {
            $checks[] = HealthCheck::warning('debug', 'Debug mode', 'On (fine for development only)');
        } else {
            $checks[] = HealthCheck::ok('debug', 'Debug mode', 'Off');
        }

        $url = (string) config('app.url');
        $checks[] = str_starts_with($url, 'https://') || $env !== 'production'
            ? HealthCheck::ok('app_url', 'Site URL', $url)
            : HealthCheck::warning('app_url', 'Site URL', $url.' is not HTTPS', 'Serve the site over HTTPS and update APP_URL.');

        return $checks;
    }

    private function appKey(): HealthCheck
    {
        return config('app.key')
            ? HealthCheck::ok('app_key', 'Encryption key', 'Set')
            : HealthCheck::error('app_key', 'Encryption key', 'APP_KEY is empty', 'Run php artisan key:generate.');
    }

    private function database(): HealthCheck
    {
        $pdo = DB::connection()->getPdo();
        $version = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);

        return HealthCheck::ok('database', 'Database', DB::connection()->getDriverName().' '.$version);
    }

    private function migrations(): HealthCheck
    {
        $migrator = $this->app->make('migrator');
        if (! $migrator->repositoryExists()) {
            return HealthCheck::error('migrations', 'Database schema', 'Not installed', 'Run the installer.');
        }
        $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));
        $ran = $migrator->getRepository()->getRan();
        $pending = array_diff(array_keys($files), $ran);

        return $pending
            ? HealthCheck::warning('migrations', 'Database schema', count($pending).' pending migration(s)', 'Run php artisan migrate after taking a backup.')
            : HealthCheck::ok('migrations', 'Database schema', 'Up to date ('.count($ran).' migrations)');
    }

    private function cache(): HealthCheck
    {
        $key = 'platform.health.'.bin2hex(random_bytes(4));
        Cache::put($key, 'ok', 10);
        $ok = Cache::get($key) === 'ok';
        Cache::forget($key);

        return $ok
            ? HealthCheck::ok('cache', 'Cache', config('cache.default'))
            : HealthCheck::error('cache', 'Cache', 'Cannot write and read back a value ('.config('cache.default').')');
    }

    private function storage(): HealthCheck
    {
        $paths = [storage_path('app'), storage_path('framework/cache'), storage_path('framework/views'), storage_path('logs'), base_path('bootstrap/cache')];
        $notWritable = array_values(array_filter($paths, fn ($p) => ! is_writable($p)));

        return $notWritable
            ? HealthCheck::error('storage', 'Writable directories', 'Not writable: '.implode(', ', array_map(fn ($p) => str_replace(base_path().DIRECTORY_SEPARATOR, '', $p), $notWritable)))
            : HealthCheck::ok('storage', 'Writable directories', 'storage/ and bootstrap/cache are writable');
    }

    private function storageLink(): HealthCheck
    {
        return file_exists(public_path('storage'))
            ? HealthCheck::ok('storage_link', 'Public storage link', 'Present')
            : HealthCheck::warning('storage_link', 'Public storage link', 'Missing: uploaded logos and avatars will not load', 'Run php artisan storage:link.');
    }

    private function queue(): array
    {
        $driver = (string) config('queue.default');
        $checks = [$driver === 'sync'
            ? HealthCheck::warning('queue', 'Queue', 'sync (jobs run during the request)', 'Use the database or redis driver with a queue worker for e-mail and long tasks.')
            : HealthCheck::ok('queue', 'Queue', $driver)];

        if (Schema::hasTable('failed_jobs')) {
            $failed = DB::table('failed_jobs')->count();
            $checks[] = $failed > 0
                ? HealthCheck::warning('failed_jobs', 'Failed jobs', $failed.' failed job(s)', 'Inspect with php artisan queue:failed.')
                : HealthCheck::ok('failed_jobs', 'Failed jobs', 'None');
        }

        return $checks;
    }

    private function scheduler(): HealthCheck
    {
        $last = Cache::get(self::SCHEDULER_HEARTBEAT);
        if (! $last) {
            return HealthCheck::warning('scheduler', 'Scheduled tasks', 'No run recorded', 'Add the cron entry: * * * * * php artisan schedule:run');
        }
        $minutes = (int) floor((time() - (int) $last) / 60);

        return $minutes <= 5
            ? HealthCheck::ok('scheduler', 'Scheduled tasks', 'Last run '.$minutes.' min ago')
            : HealthCheck::warning('scheduler', 'Scheduled tasks', 'Last run '.$minutes.' min ago', 'Check the cron entry for php artisan schedule:run.');
    }

    private function mail(): HealthCheck
    {
        $mailer = (string) config('mail.default');

        return in_array($mailer, ['log', 'array'], true)
            ? HealthCheck::warning('mail', 'E-mail', $mailer.' (messages are not delivered)', 'Configure SMTP or another mailer in .env.')
            : HealthCheck::ok('mail', 'E-mail', $mailer);
    }

    private function modules(): HealthCheck
    {
        $failed = [];
        foreach ($this->app->make(ModuleManager::class)->overview() as $row) {
            if ($row['state'] === ModuleState::Failed) {
                $failed[] = $row['manifest']->id;
            }
        }

        return $failed
            ? HealthCheck::error('modules', 'Modules', 'Failed: '.implode(', ', $failed), 'See Admin → Modules for the error.')
            : HealthCheck::ok('modules', 'Modules', 'No failed modules');
    }

    private function theme(): HealthCheck
    {
        $themes = $this->app->make(ThemeManager::class);
        $themes->fallback(); // throws when the default theme itself is broken

        return $themes->isFallingBack()
            ? HealthCheck::warning('theme', 'Community theme', 'Theme ['.$themes->activeId().'] cannot be used; the default theme is shown', 'Fix or replace it in Admin → Appearance → Themes.')
            : HealthCheck::ok('theme', 'Community theme', $themes->resolve()->name);
    }

    private function licence(): HealthCheck
    {
        $status = $this->app->make(LicenceManager::class)->status();

        return match (true) {
            $status['state'] === 'invalid' => HealthCheck::warning('licence', 'Licence', 'Not valid: '.$status['error'], 'Replace it in Admin → System → License.'),
            $status['state'] === 'none' => HealthCheck::ok('licence', 'Licence', 'None (free core)'),
            ! $status['domain_ok'] => HealthCheck::warning('licence', 'Licence', 'Valid, but not issued for '.$status['host']),
            ! $status['updates'] => HealthCheck::warning('licence', 'Licence', 'Valid; updates ended '.$status['licence']->updatesUntil->toDateString(), 'Everything keeps working. Renew to receive new releases.'),
            default => HealthCheck::ok('licence', 'Licence', 'Valid; updates until '.$status['licence']->updatesUntil->toDateString()),
        };
    }

    private function disk(): HealthCheck
    {
        $free = @disk_free_space(storage_path());
        if ($free === false) {
            return HealthCheck::warning('disk', 'Free disk space', 'Unknown');
        }
        $gb = round($free / 1024 ** 3, 1);

        return $gb < 1
            ? HealthCheck::warning('disk', 'Free disk space', $gb.' GB', 'Updates and backups need free space.')
            : HealthCheck::ok('disk', 'Free disk space', $gb.' GB');
    }
}
