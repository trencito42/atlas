<?php

namespace App\Platform\Updates;

use App\Platform\Health\HealthCheck;
use App\Platform\Health\HealthChecker;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class LaravelUpdateEnvironment implements UpdateEnvironment
{
    public function root(): string
    {
        return base_path();
    }

    public function enterMaintenance(): void
    {
        Artisan::call('down', ['--render' => 'errors::503', '--retry' => 60, '--refresh' => 30]);
    }

    public function leaveMaintenance(): void
    {
        Artisan::call('up');
    }

    public function backupDatabase(string $path): bool
    {
        $binary = (new ExecutableFinder)->find((string) config('updates.mysqldump', 'mysqldump'));
        $connection = config('database.connections.'.config('database.default'));
        if (! $binary || ($connection['driver'] ?? '') !== 'mysql') {
            return false;
        }

        $process = new Process(
            [$binary, '--single-transaction', '--quick', '--routines', '--host='.$connection['host'], '--port='.$connection['port'],
                '--user='.$connection['username'], '--result-file='.$path, $connection['database']],
            null,
            // Password via environment, never on the command line (visible in process lists).
            ['MYSQL_PWD' => (string) $connection['password']],
            null,
            900,
        );
        $process->run();

        return $process->isSuccessful() && is_file($path) && filesize($path) > 0;
    }

    public function migrate(): void
    {
        $code = Artisan::call('migrate', ['--force' => true]);
        if ($code !== 0) {
            throw new UpdateException('Database migrations failed: '.trim(Artisan::output()));
        }
    }

    public function clearCaches(): void
    {
        Artisan::call('optimize:clear');
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    public function healthProblems(): array
    {
        $problems = [];
        foreach (app(HealthChecker::class)->run() as $check) {
            if ($check->status === HealthCheck::ERROR) {
                $problems[] = $check->label.': '.$check->message;
            }
        }

        return $problems;
    }
}
