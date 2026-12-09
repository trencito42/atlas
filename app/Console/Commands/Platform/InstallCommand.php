<?php

namespace App\Console\Commands\Platform;

use App\Platform\Health\HealthCheck;
use App\Platform\Health\HealthChecker;
use App\Platform\Installer\Installer;
use App\Support\Username;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * php artisan platform:install
 *
 * The admin password is never accepted as a command-line argument (it would end
 * up in shell history and process lists). It is prompted for, or read from the
 * ATLAS_ADMIN_PASSWORD environment variable for unattended installs.
 */
class InstallCommand extends Command
{
    protected $signature = 'platform:install
        {--community-name= : Name of the community}
        {--admin-name= : Administrator username}
        {--admin-email= : Administrator e-mail address}';

    protected $description = 'Install the platform: database tables, reference data and the first administrator';

    public function handle(Installer $installer, HealthChecker $health): int
    {
        if ($installer->isInstalled()) {
            $this->components->info('The platform is already installed. Nothing to do.');

            return self::SUCCESS;
        }

        if (! config('app.key')) {
            $this->components->error('APP_KEY is empty. Run `php artisan key:generate` first.');

            return self::FAILURE;
        }

        $db = $installer->databaseStatus();
        if (! $db['ok']) {
            $this->components->error('Cannot connect to the database. Check DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env.');
            $this->line('  '.$db['error']);

            return self::FAILURE;
        }

        $this->components->info('Checking requirements');
        $blocking = false;
        foreach ($health->run() as $check) {
            if (in_array($check->key, ['php', 'extensions', 'storage', 'app_key'], true)) {
                $this->components->twoColumnDetail($check->label, $check->status === HealthCheck::OK ? '<fg=green>'.$check->message.'</>' : '<fg=red>'.$check->message.'</>');
                $blocking = $blocking || $check->status === HealthCheck::ERROR;
            }
        }
        if ($blocking) {
            $this->components->error('Fix the problems above, then run the installer again.');

            return self::FAILURE;
        }

        $community = $this->option('community-name') ?: $this->ask('Community name', config('product.community.name'));
        $name = $this->option('admin-name') ?: $this->ask('Administrator username');
        $email = $this->option('admin-email') ?: $this->ask('Administrator e-mail');
        $password = getenv('ATLAS_ADMIN_PASSWORD') ?: null;
        if (! $password) {
            if (! $this->input->isInteractive()) {
                $this->components->error('Set ATLAS_ADMIN_PASSWORD for unattended installs; the password is never taken as an argument.');

                return self::FAILURE;
            }
            $password = $this->secret('Administrator password (min. 10 characters)');
            if ($password !== $this->secret('Repeat the password')) {
                $this->components->error('The passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            ['community' => $community, 'name' => $name, 'email' => $email, 'password' => $password],
            [
                'community' => ['required', 'string', 'min:2', 'max:80'],
                'name' => array_values(array_filter(Username::rules(), fn ($r) => ! is_string($r) || ! str_starts_with($r, 'unique'))),
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', Password::min(10)->letters()->numbers()],
            ],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        try {
            $user = $installer->install(
                ['name' => $community],
                ['name' => $name, 'email' => $email, 'password' => $password],
                fn (string $step) => $this->components->task($step),
            );
        } catch (\Throwable $e) {
            $this->components->error('Installation failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->components->info("{$community} is installed. Sign in at ".url('/login')." as {$user->email}.");
        $this->line('  Next: set up the scheduler (* * * * * php artisan schedule:run) and a queue worker. See docs/INSTALLATION.md.');

        return self::SUCCESS;
    }
}
